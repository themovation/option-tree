<?php
namespace OTTest { class Probe { public function __wakeup() { $GLOBALS['woke']++; } } }
namespace {
define('OT_VERSION','probe');
function add_action(...$a) {}
function add_filter(...$a) {}
function maybe_unserialize($value) { return is_serialized($value) ? unserialize($value) : $value; }
require __DIR__.'/wp-is-serialized.php';
require $argv[1];
$GLOBALS['woke']=0;
ot_filter_std_value('',serialize(['nested'=>new \OTTest\Probe()]));
echo 'magic_method_calls='.$GLOBALS['woke']."\n";
exit($GLOBALS['woke']===0 ? 0 : 1);
}
