</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
<?php echo str_replace('<!--ACTIONS-->', $actions ?? '', ob_get_clean()); ?>
