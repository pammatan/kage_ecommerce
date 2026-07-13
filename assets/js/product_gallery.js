document.addEventListener('DOMContentLoaded', function () {
    var gallery = document.getElementById('productGallery');
    if (!gallery || parseInt(gallery.dataset.count, 10) < 2) return;

    var track = gallery.querySelector('.gallery-track');
    var thumbs = gallery.querySelectorAll('.gallery-thumb');
    var prevBtn = gallery.querySelector('.thumb-prev');
    var nextBtn = gallery.querySelector('.thumb-next');
    var viewport = gallery.querySelector('.gallery-viewport');
    var thumbsWrap = gallery.querySelector('.gallery-thumbs-wrap');
    var current = 0;
    var total = parseInt(gallery.dataset.count, 10);
    var startX = 0;
    var isDragging = false;
    var dragTarget = null;

    function updateUI() {
        track.style.transform = 'translateX(-' + (current * 100) + '%)';

        thumbs.forEach(function (thumb, i) {
            thumb.classList.toggle('active', i === current);
        });

        if (prevBtn) prevBtn.disabled = current === 0;
        if (nextBtn) nextBtn.disabled = current === total - 1;
    }

    function goTo(index) {
        current = Math.max(0, Math.min(total - 1, index));
        track.classList.remove('is-dragging');
        track.style.transform = 'translateX(-' + (current * 100) + '%)';
        updateUI();
    }

    function getClientX(e) {
        return e.touches ? e.touches[0].clientX : e.clientX;
    }

    function onDragStart(e, target) {
        isDragging = true;
        dragTarget = target;
        startX = getClientX(e);
        track.classList.add('is-dragging');
    }

    function onDragMove(e) {
        if (!isDragging || dragTarget !== viewport) return;

        var diff = getClientX(e) - startX;
        var width = viewport.offsetWidth;
        var offset = -(current * 100) + (diff / width) * 100;
        var minOffset = -((total - 1) * 100);

        offset = Math.max(minOffset, Math.min(0, offset));
        track.style.transform = 'translateX(' + offset + '%)';
    }

    function onDragEnd(e) {
        if (!isDragging) return;

        if (dragTarget === viewport) {
            var endX = e.changedTouches ? e.changedTouches[0].clientX : e.clientX;
            var diff = endX - startX;
            var threshold = viewport.offsetWidth * 0.12;

            if (diff > threshold) {
                goTo(current - 1);
            } else if (diff < -threshold) {
                goTo(current + 1);
            } else {
                goTo(current);
            }
        }

        isDragging = false;
        dragTarget = null;
    }

    if (prevBtn) prevBtn.addEventListener('click', function () { goTo(current - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { goTo(current + 1); });

    thumbs.forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            goTo(parseInt(this.dataset.index, 10));
        });
    });

    viewport.addEventListener('touchstart', function (e) { onDragStart(e, viewport); }, { passive: true });
    viewport.addEventListener('touchmove', onDragMove, { passive: true });
    viewport.addEventListener('touchend', onDragEnd, { passive: true });

    viewport.addEventListener('mousedown', function (e) {
        e.preventDefault();
        onDragStart(e, viewport);
    });
    document.addEventListener('mousemove', onDragMove);
    document.addEventListener('mouseup', onDragEnd);

    if (thumbsWrap) {
        var thumbStartX = 0;
        thumbsWrap.addEventListener('touchstart', function (e) {
            thumbStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        thumbsWrap.addEventListener('touchend', function (e) {
            var diff = e.changedTouches[0].screenX - thumbStartX;
            if (Math.abs(diff) < 40) return;
            goTo(diff > 0 ? current - 1 : current + 1);
        }, { passive: true });
    }

    updateUI();
});
