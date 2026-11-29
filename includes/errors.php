<?php foreach ($errors ?? [] as $message): ?>
<p role="alert" class="alert alert-danger"><?php echo inventory_html($message); ?></p>
<?php endforeach; ?>
