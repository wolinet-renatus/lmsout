<?php
/**
 * OUT Boost theme configuration.
 *
 * @package    theme_outboost
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$THEME->name = 'outboost';
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->parents = ['boost'];
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->prescsscallback = 'theme_outboost_get_pre_scss';
$THEME->extrascsscallback = 'theme_outboost_get_extra_scss';
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
