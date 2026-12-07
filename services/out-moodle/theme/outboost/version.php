<?php
/**
 * OUT Boost institutional theme version descriptor.
 *
 * @package    theme_outboost
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026120700;
$plugin->requires  = 2024100700; // Moodle 4.5+
$plugin->component = 'theme_outboost';
$plugin->dependencies = [
    'theme_boost' => 2024100700,
];
