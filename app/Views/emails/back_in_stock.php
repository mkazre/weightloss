<h2 style="color:#0B4EA2;margin:0 0 8px"><?= esc($product['name']) ?> is back in stock</h2>
<p>Good news — the product you asked us to watch is available again.</p>
<?= view('emails/_button', ['url' => $product['url'], 'label' => 'Order now']) ?>
