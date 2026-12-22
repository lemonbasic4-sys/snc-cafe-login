<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
// Clone structure only into a disposable database; never run fixtures on the configured database.
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/system-settings.php';
$live=snc_get_db();$qa='snc_void_qa_'.bin2hex(random_bytes(6));
$definitions=[];foreach($live->query('SHOW FULL TABLES') as $row){$v=array_values($row);if($v[1]==='BASE TABLE')$definitions[]=$live->query('SHOW CREATE TABLE `'.str_replace('`','``',$v[0]).'`')->fetch(PDO::FETCH_NUM)[1];}
$live->exec('CREATE DATABASE `'.$qa.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
try{
 putenv('SNC_DB_NAME='.$qa);$p=snc_get_db(true);$p->exec('SET FOREIGN_KEY_CHECKS=0');foreach($definitions as $ddl)$p->exec($ddl);$p->exec('SET FOREIGN_KEY_CHECKS=1');
 foreach(['admin','cashier','kitchen'] as $role)$p->prepare('INSERT INTO users(username,full_name,role,password_hash) VALUES(?,?,?,?)')->execute([$role,'QA '.$role,$role,password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT)]);
 $settings=['id'=>1]+snc_settings_defaults();$p->prepare('INSERT INTO system_settings (`'.implode('`,`',array_keys($settings)).'`) VALUES('.implode(',',array_fill(0,count($settings),'?')).')')->execute(array_values($settings));
 $run=function(array $cmd){$proc=proc_open($cmd,[1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__));$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($proc);if($exit||$err)throw new RuntimeException($out.$err);return $out;};
 foreach(['coffee-inventory.php','coffee-inventory-page.php','shared-stock.php','automatic-stock.php','inventory-optional-reason.php','piece-stock.php'] as $test)echo $run([PHP_BINARY,'tests/'.$test]);
 $p->exec("INSERT INTO menu_categories(name) VALUES('QA Coffee')");$category=(int)$p->lastInsertId();
 $payload=['action'=>'save_item','id'=>'0','name'=>'QA New Coffee API','category_id'=>(string)$category,'price'=>'129.00','pricing'=>'single','coffee_setup'=>'1'];
 $code='require "config/database.php";require "includes/auth.php";snc_start_session();$_SESSION["user"]=snc_get_db()->query("SELECT * FROM users WHERE role=\'admin\' LIMIT 1")->fetch();$_SERVER["HTTP_X_CSRF_TOKEN"]=snc_csrf_token();$_SERVER["REQUEST_METHOD"]="POST";$_SERVER["CONTENT_TYPE"]="multipart/form-data";$_POST=json_decode(getenv("SNC_QA_PAYLOAD"),true);require "api/menu.php";';
 $code='ini_set("session.save_path",sys_get_temp_dir());register_shutdown_function(static function(){if(session_status()===PHP_SESSION_ACTIVE)session_destroy();});'.$code;
 putenv('SNC_QA_PAYLOAD='.json_encode($payload));$result=json_decode($run([PHP_BINARY,'-r',$code]),true,512,JSON_THROW_ON_ERROR);
 if(empty($result['ok'])||empty($result['coffee_id']))throw new RuntimeException(json_encode($result));
 $q=$p->prepare('SELECT COUNT(*) FROM coffee_inventory_products c JOIN menu_recipes r ON r.menu_item_id=c.menu_item_id WHERE c.menu_item_id=? AND r.stock_tracking=\'recipe\'');$q->execute([$result['coffee_id']]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('New coffee was not enrolled atomically.');
 echo "PASS: new menu coffee API creates and enrolls the drink in one transaction.\n";
 $pageCode=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET=["search"=>"QA New Coffee API"];require "admin/inventory.php";',$code);
 $html=$run([PHP_BINARY,'-r',$pageCode]);
 foreach(['0 cups remaining','>Available<','Manage Ingredients'] as $label)if(!str_contains($html,$label))throw new RuntimeException('Missing product-stock state: '.$label);
 if(str_contains($html,'Inventory is unavailable'))throw new RuntimeException('Product stock query failed.');
 echo "PASS: product-stock page queries recipe capacity and shows enabled-but-unconfigured coffee accurately.\n";
 $historyCoffee=(int)$p->query('SELECT menu_item_id FROM coffee_inventory_allocations GROUP BY menu_item_id ORDER BY COUNT(*) DESC LIMIT 1')->fetchColumn();
 $historyIngredients=$p->query('SELECT ingredient_id FROM coffee_inventory_allocations WHERE menu_item_id='.$historyCoffee)->fetchAll(PDO::FETCH_COLUMN);
 $renderHistory=function(array $get)use($run,$code){return $run([PHP_BINARY,'-r',str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET='.var_export($get,true).';require "admin/inventory-history.php";',$code)]);};
 $html=$renderHistory(['coffee_id'=>$historyCoffee]);
 foreach(['All ingredients','name="coffee_id" value="'.$historyCoffee.'"','inventory.php?view=coffee#coffee-'.$historyCoffee] as $label)if(!str_contains($html,$label))throw new RuntimeException('Coffee history scope/filter missing: '.$label);
 if(str_contains($html,'Stock history is unavailable'))throw new RuntimeException('Coffee history query failed.');
 preg_match_all('/<option value="(\d+)"/',$html,$options);
 if(array_diff($options[1],$historyIngredients)||array_diff($historyIngredients,$options[1]))throw new RuntimeException('History ingredient filter leaks or omits coffee ingredients.');
 $html=$renderHistory(['coffee_id'=>$historyCoffee,'ingredient_id'=>(int)$historyIngredients[0],'page'=>2]);
 if(str_contains($html,'Stock history is unavailable')||!str_contains($html,'value="'.$historyIngredients[0].'" selected'))throw new RuntimeException('Scoped ingredient history failed.');
 $outside=(int)$p->query('SELECT ingredient_id FROM coffee_inventory_allocations WHERE menu_item_id<>'.$historyCoffee.' LIMIT 1')->fetchColumn();
 $html=$renderHistory(['coffee_id'=>$historyCoffee,'ingredient_id'=>$outside]);if(!str_contains($html,'Choose an ingredient belonging to this coffee.'))throw new RuntimeException('Cross-coffee history filter accepted.');
 $html=$renderHistory(['coffee_id'=>0]);if(!str_contains($html,'Coffee not found.'))throw new RuntimeException('Invalid coffee exposes general history.');
 echo "PASS: coffee history opens directly with all owned ingredients, scoped filters, and rejection of cross-coffee or invalid scopes.\n";
 $modalCode=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET=["item_id"=>'.$historyCoffee.',"modal"=>"1"];require "admin/recipe.php";',$code);
 $modalHtml=$run([PHP_BINARY,'-r',$modalCode]);
 foreach(['data-recipe-editing="true"','Save Recipe','data-recipe-modal-cancel','snc-recipe-workspace'] as $label)if(!str_contains($modalHtml,$label))throw new RuntimeException('Recipe modal missing: '.$label);
 foreach(['Continue to Stock','Coffee setup','id="snc-shell"'] as $label)if(str_contains($modalHtml,$label))throw new RuntimeException('Setup chrome remains in recipe modal: '.$label);
 $revision=(int)$p->query('SELECT revision FROM menu_recipes WHERE menu_item_id='.$historyCoffee." AND serving_size='' ")->fetchColumn();
 $recipeLines=$p->query('SELECT ingredient_id,quantity FROM menu_recipe_ingredients WHERE menu_item_id='.$historyCoffee." AND serving_size='' ORDER BY ingredient_id")->fetchAll();
 $recipePayload=['csrf_token'=>'','revision'=>(string)$revision,'ingredient_id'=>array_column($recipeLines,'ingredient_id'),'quantity'=>array_column($recipeLines,'quantity')];putenv('SNC_QA_RECIPE_PAYLOAD='.json_encode($recipePayload));
 $modalPost=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="POST";$_GET=["item_id"=>'.$historyCoffee.',"modal"=>"1"];$_POST=json_decode(getenv("SNC_QA_RECIPE_PAYLOAD"),true);$_POST["csrf_token"]=snc_csrf_token();require "admin/recipe.php";',$code);
 $savedOutput=$run([PHP_BINARY,'-r',$modalPost]);
 if($savedOutput!==''||(int)$p->query('SELECT revision FROM menu_recipes WHERE menu_item_id='.$historyCoffee." AND serving_size='' ")->fetchColumn()!==$revision+1)throw new RuntimeException('Modal recipe did not save.');
 echo "PASS: recipe editing renders without setup steps and saves through the modal flow.\n";

 $payload['category_id']='9999999';$payload['name']='QA Invalid New Coffee';putenv('SNC_QA_PAYLOAD='.json_encode($payload));$result=json_decode($run([PHP_BINARY,'-r',$code]),true,512,JSON_THROW_ON_ERROR);
 if(!empty($result['ok'])||(int)$p->query("SELECT COUNT(*) FROM menu_items WHERE name='QA Invalid New Coffee'")->fetchColumn())throw new RuntimeException('Invalid category did not roll back.');
 echo "PASS: invalid new-coffee details leave no partial menu item.\n";
 $payload=['action'=>'save_item','id'=>'0','name'=>'QA New Shared Fries','category_id'=>(string)$category,'price'=>'59.00','pricing'=>'sizes','medium_price'=>'79.00','large_price'=>'99.00','stock_mode'=>'weight'];
 putenv('SNC_QA_PAYLOAD='.json_encode($payload));$result=json_decode($run([PHP_BINARY,'-r',$code]),true,512,JSON_THROW_ON_ERROR);$sharedId=(int)($result['shared_stock_id']??0);
 if(empty($result['ok'])||!$sharedId)throw new RuntimeException('Shared-weight creation failed: '.json_encode($result));
 $q=$p->prepare('SELECT s.*,i.current_stock,m.availability_revision FROM shared_stock_products s JOIN inventory_ingredients i ON i.id=s.ingredient_id JOIN menu_items m ON m.id=s.menu_item_id WHERE s.menu_item_id=?');$q->execute([$sharedId]);$shared=$q->fetch();
 if(!$shared||(float)$shared['current_stock']!==0.0)throw new RuntimeException('New shared stock must start empty.');
 $pageCode=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET=["item_id"=>'. $sharedId .'];require "admin/shared-stock.php";',$code);$html=$run([PHP_BINARY,'-r',$pageCode]);
 foreach(['Set Up Stock','data-shared-total','portions[Small]','portions[Medium]','portions[Large]','Review Setup'] as $label)if(!str_contains($html,$label))throw new RuntimeException('Missing setup UI: '.$label);
 if(str_contains($html,'inventory-history.php?ingredient_id='))throw new RuntimeException('Stock History should be hidden during initial setup.');
 echo "PASS: Add Item shared-weight choice creates an empty supply and opens the portions setup.\n";
 $setup=['item_id'=>(string)$sharedId,'action'=>'setup','stage'=>'review','revision'=>'0','menu_revision'=>(string)$shared['availability_revision'],'expected_stock'=>'0.000','quantity'=>'1000','portions'=>['Small'=>'100','Medium'=>'150','Large'=>'200'],'request_key'=>bin2hex(random_bytes(16))];
 $postPage=str_replace('require "api/menu.php";','$_POST["csrf_token"]=$_SERVER["HTTP_X_CSRF_TOKEN"];$_GET=["item_id"=>'.$sharedId.'];require "admin/shared-stock.php";',$code);
 putenv('SNC_QA_PAYLOAD='.json_encode($setup));$html=$run([PHP_BINARY,'-r',$postPage]);if(!str_contains($html,'Save Setup'))throw new RuntimeException('Review step missing.');
 $q->execute([$sharedId]);if((float)$q->fetch()['current_stock']!==0.0)throw new RuntimeException('Review changed stock before confirmation.');
 $back=$setup;$back['stage']='edit';putenv('SNC_QA_PAYLOAD='.json_encode($back));$html=$run([PHP_BINARY,'-r',$postPage]);if(!str_contains($html,'value="1000"')||!str_contains($html,'Review Setup'))throw new RuntimeException('Back did not preserve setup input.');
 unset($setup['stage']);putenv('SNC_QA_PAYLOAD='.json_encode($setup));$run([PHP_BINARY,'-r',$postPage]);$q->execute([$sharedId]);if((float)$q->fetch()['current_stock']!==1000.0)throw new RuntimeException('Confirm did not save measured stock.');
 echo "PASS: review does not mutate stock; confirmation atomically saves measured grams and size portions.\n";
 $html=$run([PHP_BINARY,'-r',$pageCode]);foreach(['Manage Shared Stock','Add Stock','Update Stock','Edit Portions','Stock History'] as $label)if(!str_contains($html,$label))throw new RuntimeException('Missing shared-stock action: '.$label);
 $productPage=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET=["search"=>"QA New Shared Fries"];require "admin/inventory.php";',$code);$html=$run([PHP_BINARY,'-r',$productPage]);
 foreach(['Shared stock (g)','Manage Stock','1,000 g'] as $label)if(!str_contains($html,$label))throw new RuntimeException('Missing shared-stock product display: '.$label);
 echo "PASS: Product Stock shows the shared balance and Manage Stock action.\n";
 $sharedListCode=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET=["view"=>"shared","search"=>"QA New Shared Fries"];require "admin/inventory.php";',$code);$html=$run([PHP_BINARY,'-r',$sharedListCode]);
 foreach(['aria-current="page">Shared Stock','QA New Shared Fries','1,000 g','100 g','150 g','200 g','10 servings','6 servings','5 servings','Add Stock','Edit Portions','Update Stock','data-shared-status','role="switch"','snc-coffee-footer','from=shared'] as $label)if(!str_contains($html,$label))throw new RuntimeException('Shared Stock tab missing: '.$label);
 $q->execute([$sharedId]);if((float)$q->fetch()['current_stock']!==1000.0)throw new RuntimeException('Shared Stock list changed the existing balance.');
 foreach(['add','count','portions'] as $stockAction){
  if(!str_contains($html,'data-coffee-refill-open="shared-list-'.$stockAction.'-'.$sharedId.'"')||!str_contains($html,'id="shared-list-'.$stockAction.'-'.$sharedId.'"'))throw new RuntimeException('Shared stock action must open an inline dialog.');
 }

 foreach(['add','count','portions'] as $openAction){
  $openCode=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET=["item_id"=>'.$sharedId.',"from"=>"shared","open"=>"'.$openAction.'"];require "admin/shared-stock.php";',$code);
  $openHtml=$run([PHP_BINARY,'-r',$openCode]);if(!preg_match('/<dialog[^>]*id="shared-'.$openAction.'"[^>]*data-auto-open/',$openHtml))throw new RuntimeException('Shared action did not open its dialog: '.$openAction);
 }

 echo "PASS: Shared Stock tab shows the same supply and size estimates without creating or changing stock.\n";
 $oldTabCode=str_replace('"view"=>"shared"','"view"=>"ingredients"',$sharedListCode);$html=$run([PHP_BINARY,'-r',$oldTabCode]);if(!str_contains($html,'aria-current="page">Shared Stock'))throw new RuntimeException('Old middle-tab URL does not open Shared Stock.');
 $emptyList=str_replace('QA New Shared Fries','unmatched shared stock query',$sharedListCode);$html=$run([PHP_BINARY,'-r',$emptyList]);if(!str_contains($html,'No shared-stock products match'))throw new RuntimeException('Shared Stock empty state missing.');
 // Per Piece is a filtered view of the same product stocks, not another inventory.
 $p->prepare("UPDATE menu_items SET name='QA Per Piece Shared' WHERE id=?")->execute([$sharedId]);
 $p->exec("UPDATE menu_items SET name='QA Per Piece Coffee' WHERE name='QA New Coffee API'");
 for($n=1;$n<=8;$n++){
   $p->prepare("INSERT INTO menu_items(name,category,price,is_available) VALUES(?,'QA Piece',50,1)")->execute(['QA Per Piece '.$n]);$pieceId=(int)$p->lastInsertId();
   $p->prepare("INSERT INTO inventory_ingredients(product_id,product_size,name,base_unit,current_stock) VALUES(?,'',?,'pcs',3)")->execute([$pieceId,'QA Piece balance '.$n]);
 }
 $p->prepare('UPDATE menu_items SET archived_at=NOW() WHERE id=?')->execute([$pieceId]);
 $p->exec("INSERT INTO menu_items(name,category,price,is_available) VALUES('QA Per Piece Recipe','QA Recipe',50,1)");$recipeItem=(int)$p->lastInsertId();
 $p->prepare("INSERT INTO inventory_ingredients(product_id,product_size,name,base_unit,current_stock) VALUES(?,'','QA Recipe piece record','pcs',3)")->execute([$recipeItem]);
 $p->prepare("INSERT INTO menu_recipes(menu_item_id,serving_size,stock_tracking,revision) VALUES(?,'','recipe',1)")->execute([$recipeItem]);
 $pieceCode=str_replace('require "api/menu.php";','$_SERVER["REQUEST_METHOD"]="GET";$_GET=["view"=>"piece","search"=>"QA Per Piece"];require "admin/inventory.php";',$code);$html=$run([PHP_BINARY,'-r',$pieceCode]);
 foreach(['aria-current="page">Per Piece','name="view" value="piece"','QA Per Piece 1','Showing 1–6 of 7 products','view=piece&amp;page=2','Add Stock','Update Stock','>History</a>'] as $label)if(!str_contains($html,$label))throw new RuntimeException('Per Piece view missing: '.$label);
 foreach(['QA Per Piece Coffee','QA Per Piece Shared','QA Per Piece Recipe','QA Per Piece 8'] as $label)if(str_contains($html,$label))throw new RuntimeException('Per Piece contains an excluded item: '.$label);
 $categoryCode=str_replace('"search"=>"QA Per Piece"','"search"=>"QA Per Piece","category"=>"QA Piece"',$pieceCode);$html=$run([PHP_BINARY,'-r',$categoryCode]);if(!str_contains($html,'Showing 1–6 of 7 products'))throw new RuntimeException('Per Piece category filter failed.');
 $noPieceCode=str_replace('QA Per Piece','no matching piece item',$pieceCode);$html=$run([PHP_BINARY,'-r',$noPieceCode]);if(!str_contains($html,'No matching products.'))throw new RuntimeException('Per Piece empty state missing.');
 echo "PASS: Per Piece excludes coffee, shared-weight, automatic recipes and archived items; filters and pagination preserve the view.\n";
}finally{if(!preg_match('/^snc_void_qa_[a-f0-9]{12}$/D',$qa))throw new LogicException('Invalid QA cleanup target');$live->exec('DROP DATABASE `'.$qa.'`');}
