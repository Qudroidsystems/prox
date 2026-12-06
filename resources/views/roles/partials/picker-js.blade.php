<script>
document.querySelectorAll('.perm-all').forEach(function (b) {
    b.addEventListener('click', function () {
        var boxes = b.closest('.perm-group').querySelectorAll('input[type=checkbox]');
        var all = Array.prototype.every.call(boxes, function (x) { return x.checked; });
        boxes.forEach(function (x) { x.checked = !all; });
    });
});
</script>
