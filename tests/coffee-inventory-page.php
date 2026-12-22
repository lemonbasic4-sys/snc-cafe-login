<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/auth.php';require __DIR__.'/../includes/inventory-view.php';
$p=snc_get_db();if(!preg_match('/^snc_void_qa_[a-f0-9]+$/D',$p->query('SELECT DATABASE()')->fetchColumn()))throw new LogicException('Isolated QA database required.');
set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
function coffee_page_render(array $get):string {
    $_GET=$get;$_SERVER['REQUEST_METHOD']='GET';$user=snc_get_db()->query("SELECT * FROM users WHERE role='admin' LIMIT 1")->fetch();$csrfToken='qa';$flash=null;
    ob_start();try{require __DIR__.'/../includes/coffee-inventory-page.php';return ob_get_clean();}catch(Throwable $e){ob_end_clean();throw $e;}
}
$html=coffee_page_render(['view'=>'coffee']);
if(!str_contains($html,'href="inventory.php?view=piece">Per Piece</a>'))throw new LogicException('Coffee navigation must retain Per Piece.');
foreach(['Coffee ingredient supplies','cups remaining','snc-coffee-capacity','Used per cup','Current stock','Update Stock','Add Ingredient Stock','Add Coffee','Use an existing menu item','data-coffee-add-choices','Create new coffee','Continue to Recipe'] as $text)if(!str_contains($html,$text))throw new LogicException('Missing UI: '.$text);
foreach(['Update all stock','Actual remaining','Nothing left','How much is actually left?','Currently recorded','data-stock-preview','reason_choice','Spillage','role="switch"','Amount to add','Add Stock','data-refill-preview'] as $text)if(!str_contains($html,$text))throw new LogicException('Missing count/refill UI: '.$text);
if(str_contains($html,'For a known amount lost')||preg_match('/data-coffee-refill-open="coffee-waste-/',$html))throw new LogicException('Waste shortcut remains in stock count.');
if(str_contains($html,'Coffee inventory is unavailable'))throw new LogicException('Coffee page failed');
if(str_contains($html,'[C'))throw new LogicException('Internal balance labels exposed');
foreach(['snc-coffee-footer','Update all stock','>History</a>','inventory-history.php?coffee_id=','id="coffee-waste-','data-waste-ingredient'] as $text)if(!str_contains($html,$text))throw new LogicException('Missing compact coffee tools: '.$text);
if(!preg_match('/<nav class="snc-coffee-footer"[^>]*>(.*?)<\/nav>/s',$html,$footer)||str_contains($footer[1],'Record Waste')||str_contains($html,'>In stock</span>'))throw new LogicException('Coffee card still repeats healthy status or waste actions.');
if(str_contains($html,'More actions')||str_contains($html,'Record waste or correct stock')||str_contains($html,'snc-coffee-history-links'))throw new LogicException('Expanded coffee tools remain.');
$focus=(int)$p->query('SELECT menu_item_id FROM coffee_inventory_products ORDER BY menu_item_id LIMIT 1')->fetchColumn();
$html=coffee_page_render(['view'=>'coffee','coffee_id'=>(string)$focus,'setup'=>'stock']);
if(!preg_match('/<dialog[^>]*id="coffee-refill-'.$focus.'"[^>]*data-auto-open/s',$html))throw new LogicException('Post-recipe refill dialog does not open');
$html=coffee_page_render(['view'=>'coffee','search'=>'no matching coffee 123']);if(!str_contains($html,'No coffees match this view'))throw new LogicException('Missing empty result state');
$p->prepare("INSERT INTO menu_items(name,category,price,is_available) VALUES('QA Empty Coffee','QA',100,1)")->execute();$empty=(int)$p->lastInsertId();
$owner=$p->query("SELECT * FROM users WHERE role='admin' LIMIT 1")->fetch();snc_coffee_mutate($p,$owner,['action'=>'enroll','item_id'=>$empty,'request_key'=>bin2hex(random_bytes(16))]);
$html=coffee_page_render(['view'=>'coffee','search'=>'QA Empty Coffee']);
foreach(['What goes into one cup?','Edit Recipe'] as $text)if(!str_contains($html,$text))throw new LogicException('Missing recipe-first guidance: '.$text);
if(str_contains($html,'No ingredients allocated. Allocate stock below'))throw new LogicException('Old stock-first instructions still visible');
if(str_contains($html,'data-coffee-refill-open="coffee-refill-'))throw new LogicException('Unconfigured coffee must set its recipe before refill');
if(!str_contains($html,'id="coffee-add-dialog"')||!str_contains($html,'data-coffee-refill-open="coffee-add-dialog"'))throw new LogicException('Add Coffee modal is missing.');
restore_error_handler();echo "PASS: coffee page renders with real allocations, single-serving labels, clean ingredient names, and empty search results without PHP warnings.\n";
