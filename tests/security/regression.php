<?php
// Offline actual-function boundary tests; not a WordPress/HTTP integration suite.
namespace OTTest { class Probe { public function __wakeup() { $GLOBALS['woke']++; } } }
namespace {
define('OT_VERSION', 'candidate');
function add_action(...$args) {}
function add_filter(...$args) {}
function apply_filters($tag, $value) { return $value; }
function current_user_can(...$args) { return $GLOBALS['allowed']; }
function wp_verify_nonce($value, $action) { return $value === 'valid'; }
function is_admin() { return true; }
function get_post_meta(...$args) { $GLOBALS['reads']++; return ''; }
function maybe_serialize($value) { return serialize($value); }
require __DIR__ . '/wp-is-serialized.php';
require __DIR__ . '/../../includes/ot-functions-admin.php';
require __DIR__ . '/../../includes/class-ot-meta-box.php';
require __DIR__ . '/../../includes/class-ot-settings.php';
function delete_option($id) { $GLOBALS['deleted'][]=$id; }
$count=0;
function check($condition, $name) { global $count; if (!$condition) { throw new \RuntimeException($name); } $count++; }
$GLOBALS['woke']=0;
$normal=['title'=>'Hello O: a normal string','list'=>[['x'=>true,'y'=>null],42,3.2], 'unicode'=>'Café'];
check(ot_decode(base64_encode(serialize($normal))) === $normal, 'legacy export roundtrip');
check(ot_filter_std_value('',serialize($normal)) === $normal, 'default array roundtrip');
check(ot_filter_std_value('', 'plain text') === 'plain text', 'plain default');
check(ot_filter_std_value(['a'=>''],serialize(['a'=>'default'])) === ['a'=>'default'], 'merge defaults');
$object=['nested'=>new \OTTest\Probe()];
$serialized=serialize($object);
check(ot_decode(base64_encode($serialized)) === [], 'nested namespaced object rejected');
check(ot_filter_std_value('', $serialized) === '', 'default namespaced object rejected');
check($GLOBALS['woke']===0, 'no magic method execution');
foreach (['', '!!!', base64_encode('garbage'),base64_encode('a:1:{'),base64_encode(serialize('scalar')),base64_encode(serialize(new \stdClass()))] as $bad) {
 check(ot_decode($bad)===[], 'invalid or nonarray import');
}
check(ot_decode(['unexpected'])===[], 'array input rejected');
$cycle=[]; $cycle['self']=&$cycle;
check(ot_decode(base64_encode(serialize($cycle)))===[], 'cyclic data rejected');
$deep=[];for($i=0;$i<70;$i++){$deep=[$deep];}
check(ot_decode(base64_encode(serialize($deep)))===[], 'depth bounded');
$GLOBALS['allowed']=false;
foreach (['ot_import','ot_export','ot_save_settings','ot_modify_layouts'] as $fn) {
 $_POST=['import_data_nonce'=>'valid']; check($fn()===false, $fn.' denies unauthorized');
}
$box=new \OT_Meta_Box(['id'=>'example','fields'=>[['id'=>'field','type'=>'text']]]);
$GLOBALS['pagenow']='post.php'; $GLOBALS['reads']=0;$GLOBALS['allowed']=true;
foreach ([['field'=>'bad'], ['field'=>'bad','example_nonce'=>'invalid'],['field'=>'bad','example_nonce'=>[]]] as $post) {
 $_POST=$post; $box->save_meta_box(123,(object)['post_type'=>'post']);
 check($GLOBALS['reads']===0, 'missing/invalid/array nonce rejected before reads');
}
$_POST=['field'=>'text','example_nonce'=>'valid'];$GLOBALS['allowed']=false;
$box->save_meta_box(123,(object)['post_type'=>'post']);check($GLOBALS['reads']===0,'valid nonce unauthorized rejected');
// Empty fields let a permitted, valid-nonce save reach its normal loop without WP persistence stubs.
$box=new \OT_Meta_Box(['id'=>'example','fields'=>[]]);$GLOBALS['allowed']=true;
check($box->save_meta_box(123,(object)['post_type'=>'post'])===null,'valid permitted save accepted');
check(ot_filter_std_value('', 'i:42;') === 'i:42;', 'legacy serialized scalar preserved');
$ref=new \ReflectionClass('OT_Settings');$settings=$ref->newInstanceWithoutConstructor();
$property=$ref->getProperty('options');
$property->setValue($settings, [['id'=>'theme_options','pages'=>[['menu_slug'=>'theme','capability'=>'edit_theme_options']]]]);
$_GET=['page'=>'theme'];$_POST=['option_tree_reset_nonce'=>'valid'];$GLOBALS['deleted']=[];$GLOBALS['allowed']=false;
$settings->reset_options();check($GLOBALS['deleted']===[],'reset denies unauthorized even with nonce');
$GLOBALS['allowed']=true;$_POST=['option_tree_reset_nonce'=>'invalid'];
$settings->reset_options();check($GLOBALS['deleted']===[],'reset denies invalid nonce');
$_POST=['option_tree_reset_nonce'=>'valid'];$settings->reset_options();
check($GLOBALS['deleted']===['theme_options'],'authorized reset works');
echo "PASS $count actual-function boundary checks\n";
}
