<?php
require_once __DIR__.'/../includes/bootstrap.php';require_role(['vendor','admin']);
$user=signed_in();$isAdmin=$user['role']==='admin';$vendorId=(int)$user['user_id'];$today=new DateTimeImmutable('today');$range=$_GET['range']??'monthly';
$validDate=static function($value){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$value?:'');return $d&&$d->format('Y-m-d')===$value?$d:null;};
if($range==='daily'){$from=$today;$to=$today;}elseif($range==='weekly'){$from=$today->modify('-6 days');$to=$today;}elseif($range==='monthly'){$from=$today->modify('-29 days');$to=$today;}elseif($range==='custom'){$rawFrom=trim((string)($_GET['from']??''));$rawTo=trim((string)($_GET['to']??''));if($rawFrom===''&&$rawTo===''){$from=$today->modify('-29 days');$to=$today;}else{$from=$validDate($rawFrom);$to=$validDate($rawTo);if(!$from||!$to||$to<$from||$from->diff($to)->days>92){flash('Choose a valid date range of up to 93 days.');$range='monthly';$from=$today->modify('-29 days');$to=$today;}}}else{$range='monthly';$from=$today->modify('-29 days');$to=$today;}
$fromSql=$from->format('Y-m-d 00:00:00');$toSql=$to->modify('+1 day')->format('Y-m-d 00:00:00');$scopeProduct=$isAdmin?'1=1':'vendor_id=?';$scopeProductArgs=$isAdmin?[]:[$vendorId];$scopeView=$isAdmin?'1=1':'p.vendor_id=?';$scopeSales=$isAdmin?'1=1':'i.vendor_id=?';
$st=$pdo->prepare("SELECT COUNT(*) FROM products WHERE $scopeProduct AND created_at>=? AND created_at<?");$st->execute(array_merge($scopeProductArgs,[$fromSql,$toSql]));$listed=(int)$st->fetchColumn();$st=$pdo->prepare("SELECT COUNT(*) FROM product_views v JOIN products p ON p.product_id=v.product_id WHERE $scopeView AND v.viewed_at>=? AND v.viewed_at<?");$st->execute(array_merge($isAdmin?[]:[$vendorId],[$fromSql,$toSql]));$views=(int)$st->fetchColumn();$st=$pdo->prepare("SELECT COALESCE(SUM(i.quantity),0) units,COALESCE(SUM(i.quantity*i.unit_price),0) gross,COUNT(DISTINCT o.order_id) orders_count FROM orders o JOIN order_items i ON i.order_id=o.order_id WHERE $scopeSales AND o.created_at>=? AND o.created_at<? AND o.status<>'discarded'");$st->execute(array_merge($isAdmin?[]:[$vendorId],[$fromSql,$toSql]));$sales=$st->fetch();$sales['gross']=revenue_total($pdo,$fromSql,$toSql,$isAdmin?null:$vendorId);$st=$pdo->prepare("SELECT p.product_id,p.title,COUNT(v.view_id) view_count FROM products p LEFT JOIN product_views v ON v.product_id=p.product_id AND v.viewed_at>=? AND v.viewed_at<? WHERE $scopeView GROUP BY p.product_id HAVING view_count>0 ORDER BY view_count DESC,p.title LIMIT 5");$st->execute(array_merge([$fromSql,$toSql],$isAdmin?[]:[$vendorId]));$popular=$st->fetchAll();
$txnAmount='o.total';
$txnSql="SELECT t.created_at,$txnAmount amount,t.payment_status,o.order_id,o.status,o.phone customer_phone,o.fulfillment,u.full_name customer FROM transactions t JOIN orders o ON o.order_id=t.order_id JOIN users u ON u.user_id=o.customer_id WHERE t.created_at>=? AND t.created_at<?".($isAdmin?'':' AND EXISTS(SELECT 1 FROM order_items i WHERE i.order_id=o.order_id AND i.vendor_id=?)')." ORDER BY t.created_at DESC";
$st=$pdo->prepare($txnSql);$st->execute($isAdmin?[$fromSql,$toSql]:[$fromSql,$toSql,$vendorId]);$txnRows=$st->fetchAll();
$businessName='';$businessAddress='';
if(!$isAdmin){$st=$pdo->prepare('SELECT business_name,address AS business_address FROM vendor_profiles WHERE user_id=?');$st->execute([$vendorId]);$profile=$st->fetch()?:[];$businessName=(string)($profile['business_name']??$user['full_name']);$businessAddress=(string)($profile['business_address']??'');}
$section=($_GET['section']??'')==='earnings'?'earnings':(($_GET['section']??'')==='transactions'?'transactions':'');
$sectionQuery=$section!==''?'&amp;section='.e($section):'';
$paymentTotals=['cod'=>['count'=>0,'amount'=>0.0],'collection'=>['count'=>0,'amount'=>0.0],'pending'=>['count'=>0,'amount'=>0.0],'paid'=>['count'=>0,'amount'=>0.0],'void'=>['count'=>0,'amount'=>0.0]];
foreach($txnRows as $txnRow){
    $amount=(float)$txnRow['amount'];
    $method=(string)($txnRow['fulfillment']??'')==='collection'?'collection':'cod';
    $paymentTotals[$method]['count']++;$paymentTotals[$method]['amount']+=$amount;
    $state=strtolower((string)($txnRow['payment_status']??'pending'));
    if(!isset($paymentTotals[$state]))$paymentTotals[$state]=['count'=>0,'amount'=>0.0];
    $paymentTotals[$state]['count']++;$paymentTotals[$state]['amount']+=$amount;
}
$netEarnings=$paymentTotals['paid']['amount']+$paymentTotals['pending']['amount'];
if(($_GET['export']??'')==='csv'){
    $scopeLabel=$isAdmin?'All vendors':$businessName;
    $location=$isAdmin?'Kathmandu, Nepal':($businessAddress?:'Nepal');
    $filename='redline-'.($isAdmin?'admin':'vendor').'-statement-'.$from->format('Y-m-d').'_'.$to->format('Y-m-d').'.csv';
    csv_header($filename);
    $out=csv_open();
    // Statement header, modelled on the HelloService merchant statement.
    csv_row($out, ['REDLINE ROYALE','','','','','']);
    csv_row($out, ['Merchant Name:', $scopeLabel, 'Location:', $location,'','']);
    csv_row($out, ['Invoice Date:', date('Y-m-d H:i:s'),'','','','']);
    csv_row($out, ['Customer Name','Customer Phone','Status','Created Date','Amount/NPR','Fees/NPR']);
    $txnTotal=0.0;$txnFees=0.0;
    if($txnRows){
        foreach($txnRows as $r){
            $fee=$r['fulfillment']==='delivery'?150:0;
            $txnTotal+=(float)$r['amount'];$txnFees+=$fee;
            csv_row($out,[$r['customer'],$r['customer_phone'],ucfirst($r['status']),date('d-m-Y H:i:s',strtotime($r['created_at'])),csv_money($r['amount']),csv_money($fee)]);
        }
    }else{csv_row($out,['No transactions in this period.','','','','','']);}

    csv_row($out,['Total=','','','',csv_money($txnTotal),csv_money($txnFees)]);
    csv_row($out, ['Net Amount', 'Total Fees','','','','']);
    csv_row($out,[csv_money($txnTotal-$txnFees),csv_money($txnFees),'','','','']);
    csv_row($out,['Accounting Signature:', 'Merchant Signature:','','','','']);
    fclose($out);
    exit;
}
elseif(($_GET['export']??'')==='xlsx'){
    $scopeLabel=$isAdmin?'All vendors':$businessName;
    $location=$isAdmin?'Kathmandu, Nepal':($businessAddress?:'Nepal');
    $filename='redline-'.($isAdmin?'admin':'vendor').'-statement-'.$from->format('Y-m-d').'_'.$to->format('Y-m-d').'.xls';
    $doc=xlsx_open();
    // Reference palette: HelloService merchant statement (purple bands, lavender totals)
    $band='#5B2C83';$bandDark='#4A226B';$lav='#DCD5E8';$line='#8E7FA8';
    xlsx_style($doc,'Brand',['font'=>['name'=>'Arial','size'=>18,'bold'=>true,'color'=>'#FFFFFF'],'fill'=>'#B31B34','align'=>['horizontal'=>'Center','vertical'=>'Center']]);
    xlsx_style($doc,'Title',['font'=>['name'=>'Arial','size'=>15,'bold'=>true,'color'=>'#5B2C83'],'align'=>['horizontal'=>'Center','vertical'=>'Center']]);
    xlsx_style($doc,'MetaLabel',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528']]);
    xlsx_style($doc,'MetaValue',['font'=>['name'=>'Arial','size'=>10,'color'=>'#292528']]);
    xlsx_style($doc,'Section',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#FFFFFF'],'fill'=>$band]);
    xlsx_style($doc,'Header',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#FFFFFF'],'fill'=>$band,'border'=>$bandDark,'align'=>['horizontal'=>'Center','vertical'=>'Center','wrap'=>true]]);
    xlsx_style($doc,'Data',['font'=>['name'=>'Arial','size'=>10,'color'=>'#292528'],'border'=>$line,'align'=>['vertical'=>'Center']]);
    xlsx_style($doc,'DataCenter',['font'=>['name'=>'Arial','size'=>10,'color'=>'#292528'],'border'=>$line,'align'=>['horizontal'=>'Center','vertical'=>'Center']]);
    xlsx_style($doc,'Alt',['font'=>['name'=>'Arial','size'=>10,'color'=>'#292528'],'fill'=>'#F6F4FA','border'=>$line,'align'=>['vertical'=>'Center']]);
    xlsx_style($doc,'TotalLabel',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>$lav,'border'=>$line]);
    xlsx_style($doc,'Total',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>$lav,'border'=>$line,'numberFormat'=>'#,##0.00','align'=>['horizontal'=>'Right']]);
    xlsx_style($doc,'NetHeader',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#FFFFFF'],'fill'=>$band,'border'=>$bandDark,'align'=>['horizontal'=>'Center']]);
    xlsx_style($doc,'NetValue',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>$lav,'border'=>$line,'numberFormat'=>'#,##0.00','align'=>['horizontal'=>'Center']]);
    xlsx_style($doc,'Signature',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>'#EDEDED','border'=>'#8E7FA8','align'=>['horizontal'=>'Center','vertical'=>'Center']]);
    xlsx_style($doc,'Footer',['font'=>['name'=>'Arial','size'=>9,'italic'=>true,'color'=>'#71696C']]);
    xlsx_style($doc,'Empty',['font'=>['name'=>'Arial','size'=>10,'italic'=>true,'color'=>'#71696C'],'border'=>$line]);
    xlsx_columns($doc,[150,115,95,130,95,95]);
    // Logo / brand banner, then merchant block on the right.
    xlsx_row($doc,[['value'=>'REDLINE ROYALE','style'=>'Brand','merge'=>5]],28);
    xlsx_row($doc,[['value'=>$isAdmin?'Merchant statement - all vendors':'Merchant statement','style'=>'Title','merge'=>5]]);
    xlsx_row($doc,[['value'=>'Merchant Name:','style'=>'MetaLabel'],['value'=>$scopeLabel,'style'=>'MetaValue','merge'=>4]]);
    xlsx_row($doc,[['value'=>'Location:','style'=>'MetaLabel'],['value'=>$location,'style'=>'MetaValue','merge'=>4]]);
    xlsx_row($doc,[['value'=>'Invoice Date:','style'=>'MetaLabel'],['value'=>date('Y-m-d H:i:s'),'style'=>'MetaValue','merge'=>4]]);
    xlsx_row($doc,[]);
    // Statement table
    xlsx_row($doc,[['value'=>'Customer Name','style'=>'Header'],['value'=>'Customer Phone','style'=>'Header'],['value'=>'Status','style'=>'Header'],['value'=>'Created Date','style'=>'Header'],['value'=>'Amount/NPR','style'=>'Header'],['value'=>'Fees/NPR','style'=>'Header']]);
    $txnTotal=0.0;$txnFees=0.0;$i=0;
    if($txnRows){
        foreach($txnRows as $r){
            $fee=$r['fulfillment']==='delivery'?150:0;
            $txnTotal+=(float)$r['amount'];$txnFees+=$fee;
            $rowStyle=$i%2?'Alt':'Data';
            xlsx_row($doc,[
                ['value'=>$r['customer'],'style'=>$rowStyle],
                ['value'=>$r['customer_phone'],'style'=>$i%2?'Alt':'DataCenter'],
                ['value'=>ucfirst($r['status']),'style'=>$i%2?'Alt':'DataCenter'],
                ['value'=>date('d-m-Y H:i:s',strtotime($r['created_at'])),'style'=>$i%2?'Alt':'DataCenter'],
                ['value'=>(float)$r['amount'],'style'=>$rowStyle],
                ['value'=>$fee,'style'=>$rowStyle],
            ]);
            $i++;
        }
    }else{xlsx_row($doc,[['value'=>'No transactions in this period.','style'=>'Empty','merge'=>5]]);}
    xlsx_row($doc,[
        ['value'=>'Total=','style'=>'TotalLabel'],
        ['value'=>'','style'=>'TotalLabel'],
        ['value'=>'','style'=>'TotalLabel'],
        ['value'=>'','style'=>'TotalLabel'],
        ['value'=>$txnTotal,'style'=>'Total'],
        ['value'=>$txnFees,'style'=>'Total'],
    ]);
    xlsx_row($doc,[]);
    xlsx_row($doc,[['value'=>'Net Amount','style'=>'NetHeader','merge'=>2],['value'=>'Total Fees','style'=>'NetHeader','merge'=>2]]);
    xlsx_row($doc,[['value'=>$txnTotal-$txnFees,'style'=>'NetValue','merge'=>2],['value'=>$txnFees,'style'=>'NetValue','merge'=>2]]);
    xlsx_row($doc,[]);
    xlsx_row($doc,[['value'=>'Accounting Signature:','style'=>'Signature','merge'=>2],['value'=>'Merchant Signature:','style'=>'Signature','merge'=>2]],28);
    xlsx_render($doc,$filename);
}
$chartValues=[];$chartLabels=[];$chartData=[];$chartQuery="SELECT DATE(o.created_at) report_day,COALESCE(SUM(i.quantity*i.unit_price),0) gross FROM orders o JOIN order_items i ON i.order_id=o.order_id WHERE $scopeSales AND o.created_at>=? AND o.created_at<? AND o.status<>'discarded' GROUP BY DATE(o.created_at)";$st=$pdo->prepare($chartQuery);$st->execute(array_merge($isAdmin?[]:[$vendorId],[$fromSql,$toSql]));foreach($st->fetchAll() as $point){$chartData[$point['report_day']]=(float)$point['gross'];}for($day=$from;$day<=$to;$day=$day->modify('+1 day')){$key=$day->format('Y-m-d');$chartLabels[]=$day->format('j M');$chartValues[]=$chartData[$key]??0.0;}$chartMax=max(1.0,...$chartValues);
$pageTitle=$isAdmin?'Admin sales report':'Store performance';if($isAdmin){$workspaceType='admin';$workspaceActive='Reports';}else{$workspaceType='vendor';$workspaceActive='Sales & Reports';}include __DIR__.'/../includes/header.php';
?>
<div class="portal">
<?php
$initials = strtoupper(substr(preg_replace('/\s+/', ' ', trim((string)$user['full_name'])), 0, 1));
// Aggregate the daily figures already computed above into calendar months (max six, real values only).
$monthlyTotals = [];
foreach ($chartData as $dayKey => $dayValue) {
    $monthKey = substr((string)$dayKey, 0, 7);
    $monthlyTotals[$monthKey] = ($monthlyTotals[$monthKey] ?? 0.0) + (float)$dayValue;
}
$chartBuckets = [];
$monthCursor = new DateTimeImmutable($from->format('Y-m-01'));
$lastMonth = new DateTimeImmutable($to->format('Y-m-01'));
while ($monthCursor <= $lastMonth && count($chartBuckets) < 6) {
    $monthKey = $monthCursor->format('Y-m');
    $chartBuckets[] = ['label' => $monthCursor->format('M Y'), 'value' => $monthlyTotals[$monthKey] ?? 0.0];
    $monthCursor = $monthCursor->modify('+1 month');
}
$monthValues = array_column($chartBuckets, 'value');
$chartPeak = max(1.0, ...$monthValues);
$monthPeak = max(0.0, ...$monthValues);
$exportQuery = 'range='.e($range).'&amp;from='.e($_GET['from']??'').'&amp;to='.e($_GET['to']??'').$sectionQuery;
?>
  <header class="portal-head">
    <div>
      <p class="portal-kicker"><?=$isAdmin?'Admin control panel / Reports &amp; Analytics':'Vendor portal / Sales &amp; Reports'?></p>
      <h1><?=$isAdmin?'Sales &amp; reports':'Sales, earnings &amp; payments'?></h1>
      <p class="portal-sub"><?=$isAdmin?'Review sales, earnings and payment activity across all vendors.':'Track revenue, product interest, earnings and payment activity across the selected period.'?></p>
    </div>
    <div class="portal-head-actions">
      <span class="portal-pill"><?=e($from->format('j M Y'))?> &middot; <?=e($to->format('j M Y'))?></span>
      <div class="portal-user"><span class="portal-avatar"><?=e($initials)?></span><span><strong><?=e($user['full_name'])?></strong><small><?=e($isAdmin?'Administrator':$businessName)?> &middot; <?=$isAdmin?'Admin':'Vendor'?></small></span></div>
    </div>
  </header>

  <section class="portal-panel portal-filter" aria-label="Report filters">
    <nav class="portal-tabs" aria-label="Report period">
      <?php foreach(['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'] as $key=>$label): ?><a class="<?=$range===$key?'is-selected':''?>" href="?range=<?=$key?><?=$sectionQuery?>"><?=$label?></a><?php endforeach; ?>
      <a class="<?=$range==='custom'?'is-selected':''?>" href="?range=custom<?=$sectionQuery?>">Custom date range</a>
    </nav>
    <?php if($range==='custom'): ?><form method="get" class="portal-date-form"><input type="hidden" name="range" value="custom"><?php if($section!==''): ?><input type="hidden" name="section" value="<?=e($section)?>"><?php endif; ?><label for="from">From</label><input id="from" type="date" name="from" value="<?=e($_GET['from']??'')?>" required><label for="to">To</label><input id="to" type="date" name="to" value="<?=e($_GET['to']??'')?>" required><button type="submit">Apply</button><small>Choose dates within a 93-day period.</small></form><?php endif; ?>
    <div class="portal-export">
      <a class="button" href="?<?=$exportQuery?>&amp;export=csv">Download report</a>
      <a class="button button-secondary" href="?<?=$exportQuery?>&amp;export=xlsx">Excel statement</a>
    </div>
  </section>

  <section class="portal-stats" aria-label="Sales summary">
    <article class="portal-stat portal-stat--feature">
      <div class="portal-stat-top"><span>Products sold</span><span class="portal-pill portal-pill--light"><?=e(ucfirst($range))?></span></div>
      <strong><?=number_format((int)$sales['units'])?></strong>
      <small>Units across <?=number_format((int)$sales['orders_count'])?> orders</small>
    </article>
    <article class="portal-stat">
      <div class="portal-stat-top"><span>Revenue</span><span class="portal-pill">Gross sales</span></div>
      <strong>Rs. <?=number_format((float)$sales['gross'],2)?></strong>
      <small>From <?=number_format((int)$sales['orders_count'])?> non-cancelled orders</small>
    </article>
    <article class="portal-stat">
      <div class="portal-stat-top"><span>Most viewed</span><span class="portal-pill"><?=number_format((int)$listed)?> listed</span></div>
      <strong><?=e($popular[0]['title']??'No views yet')?></strong>
      <small><?=number_format((int)$views)?> product views in this period</small>
    </article>
    <article class="portal-stat">
      <div class="portal-stat-top"><span>Transactions</span><span class="portal-pill <?=$txnRows?'portal-pill--ok':'portal-pill--warn'?>"><?=$txnRows?'Recorded':'None'?></span></div>
      <strong><?=number_format(count($txnRows))?></strong>
      <small>Payment records in this period</small>
    </article>
  </section>

  <div class="portal-grid">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Analytics</p><h2>Monthly revenue</h2></div><span class="portal-pill">Up to 6 months</span></header>
      <div class="portal-chart" role="img" aria-label="Monthly revenue from <?=e($from->format('j M Y'))?> to <?=e($to->format('j M Y'))?>">
        <svg viewBox="0 0 640 210" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
          <?php for($y=30;$y<=165;$y+=45): ?><line x1="30" y1="<?=$y?>" x2="620" y2="<?=$y?>" class="portal-gridline"/><?php endfor; ?>
          <?php foreach($chartBuckets as $i=>$bucket): $h=(int)round(($bucket['value']/$chartPeak)*130); $x=45+$i*96; $y=165-$h; ?>
          <rect x="<?=$x?>" y="<?=$y?>" width="52" height="<?=$h?>" rx="4" class="<?=$i===count($chartBuckets)-1?'portal-bar portal-bar--current':'portal-bar'?>"/>
          <text x="<?=$x+26?>" y="188" text-anchor="middle" class="portal-axis"><?=e($bucket['label'])?></text>
          <?php endforeach; ?>
        </svg>
      </div>
      <p class="muted"><?=$monthPeak>0?'Highest month: Rs. '.number_format($monthPeak,2):'No revenue recorded in this period.'?></p>
    </section>

    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Catalogue</p><h2>Most viewed products</h2></div><span class="portal-pill">Top 5</span></header>
      <?php if(!$popular): ?><p class="muted">No product views in this period.</p><?php else: ?>
      <ul class="portal-mini-list">
        <?php foreach($popular as $p): ?><li><span><?=e($p['title'])?></span><span><?=number_format((int)$p['view_count'])?> views</span></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <p class="portal-mini-title">All product views</p>
      <p class="portal-big-number"><?=number_format((int)$views)?></p>
    </section>
  </div>

  <div class="portal-grid portal-grid--lower">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Earnings</p><h2>Payment methods</h2></div><span class="portal-pill">Payment overview</span></header>
      <ul class="portal-mini-list">
        <li><span>Cash on delivery</span><strong><?=number_format((int)$paymentTotals['cod']['count'])?> orders &middot; Rs. <?=number_format($paymentTotals['cod']['amount'],2)?></strong></li>
        <li><span>Collection at store</span><strong><?=number_format((int)$paymentTotals['collection']['count'])?> orders &middot; Rs. <?=number_format($paymentTotals['collection']['amount'],2)?></strong></li>
      </ul>
      <p class="portal-mini-title">Net earnings (paid + pending)</p>
      <p class="portal-big-number">Rs. <?=number_format($netEarnings,2)?></p>
      <p class="muted">No card details are requested or stored. COD amounts are settled when the order is delivered; collection orders are paid at the pickup point.</p>
    </section>
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Payments</p><h2>Payment status</h2></div></header>
      <ul class="portal-mini-list">
        <li><span><span class="portal-status portal-status--placed">Pending</span></span><strong><?=number_format((int)$paymentTotals['pending']['count'])?> &middot; Rs. <?=number_format($paymentTotals['pending']['amount'],2)?></strong></li>
        <li><span><span class="portal-status portal-status--delivered">Paid</span></span><strong><?=number_format((int)$paymentTotals['paid']['count'])?> &middot; Rs. <?=number_format($paymentTotals['paid']['amount'],2)?></strong></li>
        <li><span><span class="portal-status portal-status--discarded">Void</span></span><strong><?=number_format((int)$paymentTotals['void']['count'])?> &middot; Rs. <?=number_format($paymentTotals['void']['amount'],2)?></strong></li>
      </ul>
      <p class="portal-mini-title">Period</p>
      <p class="portal-sub"><?=e($from->format('j M Y'))?> to <?=e($to->format('j M Y'))?></p>
      <p class="muted">Void records belong to cancelled orders and are excluded from net earnings.</p>
    </section>
  </div>

  <section class="portal-panel">
    <header class="portal-panel-head"><div><p class="portal-kicker">History</p><h2>Transaction history</h2></div><span class="portal-pill"><?=number_format(count($txnRows))?> records</span></header>
    <?php if($txnRows): ?><div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th>Payment</th><th>Amount</th></tr></thead><tbody>
      <?php foreach($txnRows as $row): ?><tr><td>AB-<?=str_pad((string)$row['order_id'],5,'0',STR_PAD_LEFT)?></td><td><?=e($row['customer'])?></td><td><?=e(date('d M Y',strtotime($row['created_at'])))?></td><td><span class="portal-status portal-status--<?=e(str_replace(' ','-',(string)$row['status']))?>"><?=e(ucfirst((string)$row['status']))?></span></td><td><?=e(ucfirst(str_replace('_',' ',(string)$row['payment_status'])))?></td><td>Rs. <?=number_format((float)$row['amount'],2)?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><p class="muted">No transactions in this period.</p><?php endif; ?>
  </section>
</div>
<?php include __DIR__.'/../includes/footer.php';?>
