<?php
declare(strict_types=1);
require __DIR__.'/../includes/inventory-view.php';
require __DIR__.'/../includes/inventory.php';
$products=true;$user=['role'=>'admin'];$search='';$category='';$page=1;$pages=1;$productPageSize=6;$total=4;
$items=[];
foreach([['Ready',1,9,1],['Empty',1,0,1],['Needs Recipe',1,0,0],['Paused',0,9,1]] as $i=>[$name,$enabled,$remaining,$recipe]){
    $items[]=['id'=>$i+1,'name'=>$name,'category'=>'Coffee','has_image'=>0,'coffee_inventory'=>1,'is_available'=>$enabled,'balances'=>[['id'=>10+$i,'name'=>$name,'product_size'=>'','current_stock'=>0,'tracking'=>'recipe','has_recipe'=>$recipe,'remaining'=>$remaining]]];
}
$items[]=['id'=>5,'name'=>'Direct empty','category'=>'QA','has_image'=>0,'is_available'=>1,'balances'=>[['id'=>20,'name'=>'Direct empty','product_size'=>'','current_stock'=>0,'tracking'=>'manual','remaining'=>0]]];
$fries=['id'=>6,'name'=>'French Fries','category'=>'Starters','has_image'=>0,'is_available'=>1,'medium_price'=>79,'large_price'=>99,'shared_stock'=>30,'shared_quantity'=>'1000.000','balances'=>[]];
foreach(['Small'=>10,'Medium'=>6,'Large'=>5] as $size=>$remaining)$fries['balances'][]=['id'=>30,'name'=>'Fries supply','product_size'=>$size,'current_stock'=>0,'tracking'=>'recipe','has_recipe'=>1,'remaining'=>$remaining,'portion_quantity'=>['Small'=>100,'Medium'=>150,'Large'=>200][$size]];
$items[]=$fries;$total=count($items);
ob_start();require __DIR__.'/../includes/product-stock-view.php';$html=ob_get_clean();
foreach(['9 cups remaining','0 cups remaining','>Availability<','>Available<','>Unavailable<','Manage Ingredients'] as $label)if(!str_contains($html,$label))throw new LogicException('Missing stock display: '.$label);
if(str_contains($html,'From ingredients')||str_contains($html,'Coffee supplies'))throw new LogicException('Ambiguous stock wording remains.');
foreach(['>Out of stock<','>Ready to sell<','Selling enabled','Selling disabled','Selling &amp; availability'] as $label)if(str_contains($html,$label))throw new LogicException('Extra availability label remains: '.$label);
foreach(['snc-stock-shared-amount','1,000 g','View sizes','10 servings','100 g per serving','150 g per serving','200 g per serving','All sizes use the same stock. These estimates are not added together.'] as $label)if(!str_contains($html,$label))throw new LogicException('Missing shared-stock display: '.$label);
if(str_contains($html,'Managed together'))throw new LogicException('Repeated shared-stock action hint remains.');
foreach(['Manage recipe','Use shared stock by weight','Set Up Shared Stock'] as $label)if(str_contains($html,$label))throw new LogicException('Removed regular-item action remains: '.$label);
if(!str_contains($html,'>History</a>')||str_contains($html,'popovertarget='))throw new LogicException('History must be directly accessible without a menu.');
echo "PASS: coffee cup capacity, manual selling controls and actual readiness render separately.\n";
