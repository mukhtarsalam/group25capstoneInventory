<?php foreach ($successes ?? [] as $message): ?>
<p role="status" class="alert alert-success"><?php echo inventory_html($message); ?></p>
<?php endforeach; ?>
