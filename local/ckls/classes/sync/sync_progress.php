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

namespace local_ckls\sync;

/**
 * Live progress of the full catalogue sync (stored in plugin config).
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_progress {
    /** @var string Importing training courses. */
    public const PHASE_COURSES = 'courses';
    /** @var string Importing training sessions. */
    public const PHASE_SESSIONS = 'sessions';
    /** @var string Fetching session translations. */
    public const PHASE_LANGUAGES = 'languages';

    /** @var int Seconds without progress after which a sync is treated as dead. */
    public const HEARTBEAT_TIMEOUT = 600;

    /**
     * Mark a sync as started.
     *
     * @return void
     */
    public static function start(): void {
        set_config('sync_in_progress', 1, 'local_ckls');
        set_config('sync_started_at', time(), 'local_ckls');
        self::set_phase(self::PHASE_COURSES, 0);
    }

    /**
     * Enter a phase and reset its counters.
     *
     * @param string $phase One of the PHASE_* constants
     * @param int $total Items expected in this phase
     * @return void
     */
    public static function set_phase(string $phase, int $total): void {
        set_config('sync_phase', $phase, 'local_ckls');
        set_config('sync_courses_total', max(0, $total), 'local_ckls');
        set_config('sync_courses_done', 0, 'local_ckls');
        self::beat();
    }

    /**
     * Set the number of items expected in the current phase.
     *
     * @param int $total
     * @return void
     */
    public static function set_total(int $total): void {
        set_config('sync_courses_total', max(0, $total), 'local_ckls');
        self::beat();
    }

    /**
     * Set the number of items done in the current phase.
     *
     * @param int $done
     * @return void
     */
    public static function set_done(int $done): void {
        set_config('sync_courses_done', max(0, $done), 'local_ckls');
        self::beat();
    }

    /**
     * Record that the sync is still alive.
     *
     * @return void
     */
    public static function beat(): void {
        set_config('sync_heartbeat', time(), 'local_ckls');
    }

    /**
     * Mark the sync as finished.
     *
     * @return void
     */
    public static function finish(): void {
        set_config('sync_in_progress', 0, 'local_ckls');
    }

    /**
     * Clear the in-progress flag when the sync stopped reporting (process killed or crashed).
     *
     * @return void
     */
    public static function reconcile_stale(): void {
        if (!get_config('local_ckls', 'sync_in_progress')) {
            return;
        }
        $heartbeat = (int) get_config('local_ckls', 'sync_heartbeat');
        if ($heartbeat < time() - self::HEARTBEAT_TIMEOUT) {
            self::finish();
        }
    }

    /**
     * Current sync progress.
     *
     * @return array{in_progress: bool, queued: bool, phase: string, courses_total: int, courses_done: int, started_at: int}
     */
    public static function snapshot(): array {
        self::reconcile_stale();
        $inprogress = (bool) get_config('local_ckls', 'sync_in_progress');
        return [
            'in_progress' => $inprogress,
            'queued' => !$inprogress && sync_runner::has_pending_full_sync(),
            'phase' => $inprogress ? (string) get_config('local_ckls', 'sync_phase') : '',
            'courses_total' => (int) get_config('local_ckls', 'sync_courses_total'),
            'courses_done' => (int) get_config('local_ckls', 'sync_courses_done'),
            'started_at' => (int) get_config('local_ckls', 'sync_started_at'),
        ];
    }
}
