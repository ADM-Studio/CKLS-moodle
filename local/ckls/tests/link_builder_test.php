<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_ckls;

/**
 * Tests for link builder.
 *
 * @covers \local_ckls\sso\link_builder
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class link_builder_test extends \advanced_testcase {
    /**
     * Sample learner profile.
     *
     * @return array{candidate_login: string, email: string, firstname: string, name: string, group_id: int}
     */
    private function sample_profile(): array {
        return [
            'candidate_login' => 'john.doe@example.com',
            'email' => 'john.doe@example.com',
            'firstname' => 'John',
            'name' => 'Doe',
            'group_id' => 1,
        ];
    }

    public function test_hash_is_deterministic(): void {
        $this->resetAfterTest();
        set_config('sso_api_key', 'test-api-key', 'local_ckls');
        set_config('sso_use_timestamp', 0, 'local_ckls');

        $builder = new \local_ckls\sso\link_builder();
        $paramstring = $builder->build_param_string(780, 539, $this->sample_profile());

        $expected = 'training/780/session/539/enroll/yes/register/yes/name/Doe/firstname/John/' .
            'candidate_login/john.doe@example.com/email/john.doe@example.com/hide_navigation/yes/group_id/1/';
        $this->assertEquals($expected, $paramstring);

        $hash1 = $builder->build_hash($paramstring);
        $hash2 = $builder->build_hash($paramstring);
        $this->assertEquals($hash1, $hash2);
        $this->assertEquals(128, strlen($hash1));
    }

    public function test_build_url_uses_ckls_format_with_hash_at_end(): void {
        $this->resetAfterTest();
        set_config('sso_api_key', 'test-api-key', 'local_ckls');
        set_config('sso_use_timestamp', 0, 'local_ckls');
        set_config('platform', 'demo.crossknowledge.com', 'local_ckls');

        $builder = new \local_ckls\sso\link_builder();
        $url = $builder->build_url(780, 539, $this->sample_profile());

        $this->assertStringStartsWith('https://demo.crossknowledge.com/sso/training/780/session/539/', $url);
        $this->assertStringContainsString('candidate_login', $url);
        $this->assertStringContainsString('enroll/yes', $url);
        $this->assertStringContainsString('register/yes', $url);
        $this->assertStringContainsString('hide_navigation/yes', $url);
        $this->assertMatchesRegularExpression('#/hash/[a-f0-9]{128}/$#', $url);
    }

    public function test_timestamp_uses_iso8601_duration_format(): void {
        $this->resetAfterTest();
        set_config('sso_api_key', 'test-api-key', 'local_ckls');
        set_config('sso_use_timestamp', 1, 'local_ckls');
        set_config('sso_link_ttl_minutes', 5, 'local_ckls');

        $builder = new \local_ckls\sso\link_builder();
        $paramstring = $builder->build_param_string(780, 539, $this->sample_profile());

        $this->assertMatchesRegularExpression(
            '/\/ts\/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z-PT5M\/$/',
            $paramstring
        );
        $this->assertStringNotContainsString('GMT', $paramstring);
    }

    public function test_ckls_example_hash_matches_spec(): void {
        $this->resetAfterTest();
        set_config('sso_api_key', '00112233445566778899aabbccddeeff', 'local_ckls');

        $builder = new \local_ckls\sso\link_builder();
        $paramstring = 'training/780/session/539/enroll/yes/register/yes/name/Doe/firstname/John/' .
            'candidate_login/john.doe@example.com/email/john.doe@example.com/hide_navigation/yes/group_id/1/' .
            'debugmode/ffeeddccbbaa99887766554433221100/ts/2026-06-08T12:06:27Z-PT5760M/';

        $this->assertEquals(
            'df113953decbb77c4a10193a2e7553603230b6f9be45f495009ee3bb2800b2aa' .
                '8d0e2ec74ffea51ec6d2a379fffc44c315feaceb170e64e23251c96b4189b807',
            $builder->build_hash($paramstring)
        );
    }

    public function test_debugmode_included_when_configured(): void {
        $this->resetAfterTest();
        set_config('sso_use_timestamp', 0, 'local_ckls');
        set_config('sso_debugmode', 'ffeeddccbbaa99887766554433221100', 'local_ckls');

        $builder = new \local_ckls\sso\link_builder();
        $paramstring = $builder->build_param_string(780, 539, $this->sample_profile());

        $this->assertStringContainsString(
            'debugmode/ffeeddccbbaa99887766554433221100/',
            $paramstring
        );
    }

    public function test_build_user_profile_maps_sso_fields(): void {
        $this->resetAfterTest();
        set_config('default_entity_id', 42, 'local_ckls');
        set_config('learner_login_strategy', 'email', 'local_ckls');

        $user = (object) [
            'email' => 'learner@example.com',
            'firstname' => 'Ada',
            'lastname' => 'Lovelace',
            'username' => 'ada',
            'id' => 7,
        ];

        $builder = new \local_ckls\sso\link_builder();
        $profile = $builder->build_user_profile($user);

        $this->assertEquals([
            'candidate_login' => 'learner@example.com',
            'email' => 'learner@example.com',
            'firstname' => 'Ada',
            'name' => 'Lovelace',
            'group_id' => 42,
        ], $profile);
    }

    public function test_resolve_login_strategies(): void {
        $this->resetAfterTest();
        $user = (object) [
            'email' => 'e@x.com',
            'username' => 'user1',
            'id' => 99,
        ];
        $builder = new \local_ckls\sso\link_builder();

        set_config('learner_login_strategy', 'email', 'local_ckls');
        $this->assertEquals('e@x.com', $builder->resolve_login($user));

        set_config('learner_login_strategy', 'username', 'local_ckls');
        $this->assertEquals('user1', $builder->resolve_login($user));

        set_config('learner_login_strategy', 'moodle_id', 'local_ckls');
        $this->assertEquals('moodle_99', $builder->resolve_login($user));
    }
}
