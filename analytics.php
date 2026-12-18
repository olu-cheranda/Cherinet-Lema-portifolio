<?php
$analyticsId = setting($pdo, 'analytics_id');
if ($analyticsId && preg_match('/^G-[A-Z0-9]+$/i', $analyticsId)):
?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($analyticsId) ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', <?= json_encode($analyticsId) ?>, { 'anonymize_ip': true });
</script>
<?php endif; ?>