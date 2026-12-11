<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer']);
$today=new DateTimeImmutable('today');$range=$_GET['range']??'monthly';
$parse=static function($value){$date=DateTimeImmutable::createFromFormat('!Y-m-d',$value?:'');return $date&&$date->format('Y-m-d')===$value?$date:null;};
if($range==='daily'){$from=$today;$to=$today;}elseif($range==='weekly'){$from=$today->modify('-6 days');$to=$today;}elseif($range==='monthly'){$from=$today->modify('-29 days');$to=$today;}elseif($range==='custom'){$from=$parse($_GET['from']??'');$to=$parse($_GET['to']??'');if(!$from||!$to||$to<$from){flash('Choose a valid custom date range.');$range='monthly';$from=$today->modify('-29 days');$to=$today;}}else{$range='monthly';$from=$today->modify('-29 days');$to=$today;}
$fromSql=$from->format('Y-m-d 00:00:00');$toSql=$to->modify('+1 day')->format('Y-m-d 00:00:00');$customerId=(int)signed_in()['user_id'];
$st=$pdo->prepare('SELECT COUNT(t.transaction_id) transaction_count,COALESCE(SUM(t.amount),0) spend FROM transactions t JOIN orders o ON o.order_id=t.order_id WHERE o.customer_id=? AND t.created_at>=? AND t.created_at<?');$st->execute([$customerId,$fromSql,$toSql]);$summary=$st->fetch();
$st=$pdo->prepare("SELECT COUNT(*) total_orders,SUM(status='delivered') completed,SUM(status IN ('placed','vendor accepted','ready for delivery','shipped')) pending,SUM(status='discarded') cancelled FROM orders WHERE customer_id=? AND created_at>=? AND created_at<?");$st->execute([$customerId,$fromSql,$toSql]);$orderStats=$st->fetch();
$st=$pdo->prepare('SELECT o.order_id,o.status,o.fulfillment,o.phone customer_phone,t.payment_method,t.payment_status,t.amount,t.created_at,COALESCE(SUM(i.quantity),0) units FROM transactions t JOIN orders o ON o.order_id=t.order_id LEFT JOIN order_items i ON i.order_id=o.order_id WHERE o.customer_id=? AND t.created_at>=? AND t.created_at<? GROUP BY t.transaction_id ORDER BY t.created_at DESC');$st->execute([$customerId,$fromSql,$toSql]);$transactions=$st->fetchAll();$qty=0;foreach($transactions as $row)$qty+=(int)$row['units'];
if(($_GET['export']??'')==='csv'){
    $user=signed_in();
    $filename='redline-customer-statement-'.$from->format('Y-m-d').'_'.$to->format('Y-m-d').'.csv';
    csv_header($filename);
    $out=csv_open();
    // Statement header, modelled on the HelloService merchant statement.
    csv_row($out, ['REDLINE ROYALE','','','','','']);
    csv_row($out, ['Customer Name:', $user['full_name'], 'Email:', $user['email'],'','']);
    csv_row($out, ['Invoice Date:', date('Y-m-d H:i:s'),'','','','']);
    csv_row($out, ['Customer Name','Customer Phone','Status','Created Date','Amount/NPR','Fees/NPR']);
    $txnTotal=0.0;$txnFees=0.0;
    if($transactions){
        foreach($transactions as $row){
            $fee=$row['fulfillment']==='delivery'?150:0;
            $txnTotal+=(float)$row['amount'];$txnFees+=$fee;
            csv_row($out,[$user['full_name'],$row['customer_phone'],ucfirst($row['status']),date('d-m-Y H:i:s',strtotime($row['created_at'])),csv_money($row['amount']),csv_money($fee)]);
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
    $user=signed_in();
    $filename='redline-customer-statement-'.$from->format('Y-m-d').'_'.$to->format('Y-m-d').'.xls';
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
    xlsx_style($doc,'AltCenter',['font'=>['name'=>'Arial','size'=>10,'color'=>'#292528'],'fill'=>'#F6F4FA','border'=>$line,'align'=>['horizontal'=>'Center','vertical'=>'Center']]);
    xlsx_style($doc,'TotalLabel',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>$lav,'border'=>$line]);
    xlsx_style($doc,'Total',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>$lav,'border'=>$line,'numberFormat'=>'#,##0.00','align'=>['horizontal'=>'Right']]);
    xlsx_style($doc,'NetHeader',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#FFFFFF'],'fill'=>$band,'border'=>$bandDark,'align'=>['horizontal'=>'Center']]);
    xlsx_style($doc,'NetValue',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>$lav,'border'=>$line,'numberFormat'=>'#,##0.00','align'=>['horizontal'=>'Center']]);
    xlsx_style($doc,'Signature',['font'=>['name'=>'Arial','size'=>10,'bold'=>true,'color'=>'#292528'],'fill'=>'#EDEDED','border'=>'#8E7FA8','align'=>['horizontal'=>'Center','vertical'=>'Center']]);
    xlsx_style($doc,'Footer',['font'=>['name'=>'Arial','size'=>9,'italic'=>true,'color'=>'#71696C']]);
    xlsx_style($doc,'Empty',['font'=>['name'=>'Arial','size'=>10,'italic'=>true,'color'=>'#71696C'],'border'=>$line]);
    xlsx_columns($doc,[150,115,95,130,95,95]);
    // Brand banner, then the statement block on the right.
    xlsx_row($doc,[['value'=>'REDLINE ROYALE','style'=>'Brand','merge'=>5]],28);
    xlsx_row($doc,[['value'=>'Customer statement','style'=>'Title','merge'=>5]]);
    xlsx_row($doc,[['value'=>'Customer Name:','style'=>'MetaLabel'],['value'=>$user['full_name'],'style'=>'MetaValue','merge'=>4]]);
    xlsx_row($doc,[['value'=>'Email:','style'=>'MetaLabel'],['value'=>$user['email'],'style'=>'MetaValue','merge'=>4]]);
    xlsx_row($doc,[['value'=>'Invoice Date:','style'=>'MetaLabel'],['value'=>date('Y-m-d H:i:s'),'style'=>'MetaValue','merge'=>4]]);
    xlsx_row($doc,[]);
    // Statement table
    xlsx_row($doc,[['value'=>'Customer Name','style'=>'Header'],['value'=>'Customer Phone','style'=>'Header'],['value'=>'Status','style'=>'Header'],['value'=>'Created Date','style'=>'Header'],['value'=>'Amount/NPR','style'=>'Header'],['value'=>'Fees/NPR','style'=>'Header']]);
    $txnTotal=0.0;$txnFees=0.0;$i=0;
    if($transactions){
        foreach($transactions as $row){
            $fee=$row['fulfillment']==='delivery'?150:0;
            $txnTotal+=(float)$row['amount'];$txnFees+=$fee;
            xlsx_row($doc,[
                ['value'=>$user['full_name'],'style'=>$i%2?'Alt':'Data'],
                ['value'=>$row['customer_phone'],'style'=>$i%2?'AltCenter':'DataCenter'],
                ['value'=>ucfirst($row['status']),'style'=>$i%2?'AltCenter':'DataCenter'],
                ['value'=>date('d-m-Y H:i:s',strtotime($row['created_at'])),'style'=>$i%2?'AltCenter':'DataCenter'],
                ['value'=>(float)$row['amount'],'style'=>$i%2?'Alt':'Data'],
                ['value'=>$fee,'style'=>$i%2?'Alt':'Data'],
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
    // Net amount / total fees summary boxes
    xlsx_row($doc,[['value'=>'Net Amount','style'=>'NetHeader','merge'=>2],['value'=>'Total Fees','style'=>'NetHeader','merge'=>2]]);
    xlsx_row($doc,[['value'=>$txnTotal-$txnFees,'style'=>'NetValue','merge'=>2],['value'=>$txnFees,'style'=>'NetValue','merge'=>2]]);
    xlsx_row($doc,[]);
    xlsx_row($doc,[['value'=>'Accounting Signature:','style'=>'Signature','merge'=>2],['value'=>'Merchant Signature:','style'=>'Signature','merge'=>2]],28);
    xlsx_render($doc,$filename);
}
$days = (int)$from->diff($to)->days + 1;
$bucketCount = min(6, max(1, $days));
$buckets = [];
for ($i = 0; $i < $bucketCount; $i++) {
    $start = $from->modify('+'.(int)floor($i * $days / $bucketCount).' days');
    $end = $from->modify('+'.(int)floor(($i + 1) * $days / $bucketCount).' days');
    $buckets[] = ['label'=>$start->format('d M'), 'value'=>0.0, 'start'=>$start, 'end'=>$end];
}
foreach ($transactions as $row) {
    $date = new DateTimeImmutable(date('Y-m-d', strtotime($row['created_at'])));
    foreach ($buckets as &$bucket) {
        if ($date >= $bucket['start'] && $date < $bucket['end']) { $bucket['value'] += (float)$row['amount']; break; }
    }
}
unset($bucket);
$peak = max(1.0, max(array_column($buckets, 'value')));
$pageTitle='Purchase report';$workspaceType='customer';$workspaceActive='Reports';include __DIR__.'/../includes/header.php';
?>
<div class="portal">
  <header class="portal-head">
    <div>
      <p class="portal-kicker">Customer account / Reports</p>
      <h1>Your order activity</h1>
      <p class="portal-sub">Review your spending, order status and transaction history for the selected period.</p>
    </div>
    <div class="portal-head-actions">
      <span class="portal-pill"><?=e($from->format('d M Y'))?> – <?=e($to->format('d M Y'))?></span>
      <div class="portal-user"><span class="portal-avatar"><?=e(strtoupper(substr((string)signed_in()['full_name'],0,1)))?></span><span><strong><?=e(signed_in()['full_name'])?></strong><small>Customer</small></span></div>
    </div>
  </header>

  <section class="portal-panel portal-filter">
    <nav class="portal-tabs" aria-label="Report period">
      <?php foreach(['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'] as $key=>$label): ?><a class="<?= $range===$key?'is-selected':'' ?>" href="?range=<?=$key?>"><?=$label?></a><?php endforeach; ?>
      <a class="<?= $range==='custom'?'is-selected':'' ?>" href="?range=custom&amp;from=<?=e($_GET['from']??'')?>&amp;to=<?=e($_GET['to']??'')?>">Custom date range</a>
    </nav>
    <?php if($range==='custom'): ?><form method="get" class="portal-date-form"><input type="hidden" name="range" value="custom"><label for="from">From</label><input id="from" type="date" name="from" value="<?=e($_GET['from']??'')?>" required><label for="to">To</label><input id="to" type="date" name="to" value="<?=e($_GET['to']??'')?>" required><button type="submit">Apply</button></form><?php endif; ?>
    <div class="portal-export">
      <a class="button" href="?range=<?=e($range)?>&amp;from=<?=e($_GET['from']??'')?>&amp;to=<?=e($_GET['to']??'')?>&amp;export=csv">Download report</a>
      <a class="button button-secondary" href="?range=<?=e($range)?>&amp;from=<?=e($_GET['from']??'')?>&amp;to=<?=e($_GET['to']??'')?>&amp;export=xlsx">Excel statement</a>
    </div>
  </section>

  <section class="portal-stats portal-report-stats" aria-label="Order activity summary">
    <article class="portal-stat portal-stat--feature"><div class="portal-stat-top"><span>Total transaction amount</span><span class="portal-pill portal-pill--light"><?=e(ucfirst($range))?></span></div><strong>Rs. <?=number_format((float)$summary['spend'],2)?></strong><small>Across <?=number_format((int)$summary['transaction_count'])?> transactions</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Total orders</span></div><strong><?=(int)$orderStats['total_orders']?></strong><small>Placed in this period</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Products ordered</span></div><strong><?=$qty?> items</strong><small>Total unit quantity</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Completed</span><span class="portal-pill portal-pill--ok">Delivered</span></div><strong><?=(int)$orderStats['completed']?></strong><small>Successfully delivered</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Pending</span><span class="portal-pill portal-pill--warn">In progress</span></div><strong><?=(int)$orderStats['pending']?></strong><small>Awaiting fulfilment</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Cancelled</span></div><strong><?=(int)$orderStats['cancelled']?></strong><small>Discarded orders</small></article>
  </section>

  <div class="portal-grid">
    <section class="portal-panel portal-chart-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Analytics</p><h2>Spending overview</h2></div><span class="portal-pill">Period breakdown</span></header>
      <div class="portal-chart" role="img" aria-label="Spending by date">
        <svg viewBox="0 0 640 210" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
          <?php for ($y = 30; $y <= 165; $y += 45): ?><line x1="30" y1="<?=$y?>" x2="620" y2="<?=$y?>" class="portal-gridline"/><?php endfor; ?>
          <?php foreach ($buckets as $i => $b): $h = round(($b['value'] / $peak) * 130); $x = 45 + $i * 96; $y = 165 - $h; ?>
          <rect x="<?=$x?>" y="<?=$y?>" width="52" height="<?=$h?>" rx="4" class="<?=$i===count($buckets)-1?'portal-bar portal-bar--current':'portal-bar'?>"/>
          <text x="<?=$x + 26?>" y="188" text-anchor="middle" class="portal-axis"><?=e($b['label'])?></text>
          <?php endforeach; ?>
        </svg>
      </div>
      <p class="portal-chart-note">Peak period: Rs. <?=number_format($peak,2)?></p>
    </section>
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Fulfilment</p><h2>Order status</h2></div></header>
      <ul class="portal-mini-list portal-status-list">
        <li><span><span class="portal-status portal-status--delivered">Delivered</span></span><strong><?=(int)$orderStats['completed']?></strong></li>
        <li><span><span class="portal-status portal-status--placed">In progress</span></span><strong><?=(int)$orderStats['pending']?></strong></li>
        <li><span><span class="portal-status portal-status--discarded">Cancelled</span></span><strong><?=(int)$orderStats['cancelled']?></strong></li>
      </ul>
      <p class="portal-mini-title">Statement period</p>
      <p class="portal-sub"><?=e($from->format('d M Y'))?> to <?=e($to->format('d M Y'))?></p>
    </section>
  </div>

  <section class="portal-panel">
    <header class="portal-panel-head"><div><p class="portal-kicker">History</p><h2>Transaction history</h2></div><span class="portal-pill"><?=count($transactions)?> records</span></header>
    <?php if($transactions): ?><div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Status</th><th>Payment</th><th>Total</th></tr></thead><tbody>
      <?php foreach($transactions as $row): ?><tr><td>AB-<?=str_pad((string)$row['order_id'],5,'0',STR_PAD_LEFT)?></td><td><?=e(date('d M Y',strtotime($row['created_at'])))?></td><td><?=(int)$row['units']?></td><td><span class="portal-status portal-status--<?=e(str_replace(' ','-',$row['status']))?>"><?=e(ucfirst($row['status']))?></span></td><td><?=e(ucfirst(str_replace('_',' ',$row['payment_status'])))?></td><td>Rs. <?=number_format((float)$row['amount'],2)?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><p class="muted">No orders were placed in this period.</p><?php endif; ?>
  </section>
</div>
<?php include __DIR__.'/../includes/footer.php';?>
