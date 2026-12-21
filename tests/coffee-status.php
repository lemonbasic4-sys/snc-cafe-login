<?php
declare(strict_types=1);
require __DIR__.'/../includes/coffee-status.php';
$coffee=['manual_available'=>1];$parts=[7=>['quantity'=>'100']];
$balances=[7=>['is_active'=>1,'current_stock'=>'900','display_name'=>'Coffee beans']];
$check=static function(array $actual,string $key,string $reason):void {
    if($actual[0]!==$key||!str_contains($actual[2],$reason))throw new LogicException(json_encode($actual));
};
$check(snc_coffee_status($coffee,'',$parts,$balances,9),'available','9 cups available');
$check(snc_coffee_status(['manual_available'=>0],'',$parts,$balances,9),'paused','manually turned off');
$check(snc_coffee_status($coffee,'',[],[],0),'setup','recipe');
$balances[7]['current_stock']='99';
$check(snc_coffee_status($coffee,'',$parts,$balances,0),'out','Coffee beans');
$balances[7]['current_stock']='900';$balances[7]['is_active']=0;
$check(snc_coffee_status($coffee,'',$parts,$balances,9),'out','Coffee beans');
$check(snc_coffee_status($coffee,'',$parts,[],0),'out','Missing ingredient');
$check(snc_coffee_status($coffee+['small_status'=>'temporarily_unavailable'],'Small',$parts,$balances,9),'paused','Small');
$balances[7]['is_active']=1;
$check(snc_coffee_status($coffee,'Small',$parts,$balances,0),'out','one cup');
echo "PASS: available, manual pause, missing recipe, depleted/inactive/missing ingredients and selected-size status.\n";
