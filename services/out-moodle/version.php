<?php

// This file integrates OUT Moodle within the LMSOUT monorepo.
//
// Developed by Wolinet Technology for The Open University of Tanzania (OUT - IEMT).
// Governed by the Wolinet Licence (see ../../LICENSE and ./COPYING.txt).
// Derived from Moodle core (http://moodle.org/) under the GNU GPL v3 or later.

/**
 * OUT MOODLE VERSION INFORMATION.
 *
 * This file defines the current version of the OUT Moodle code being used
 * within the unified LMSOUT monorepo engineered by Wolinet Technology.
 *
 * @package    core
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$version  = 2024100717.00;              // 20241007      = branching date YYYYMMDD - do not modify!
                                        //         RR    = release increments - 00 in DEV branches.
                                        //           .XX = incremental changes.
$release  = '4.5.17 — OUT Moodle (Wolinet Technology · 20261207)'; // Human-friendly institutional version name
$branch   = '405';                      // This version's branch.
$maturity = MATURITY_STABLE;            // This version's maturity level.
