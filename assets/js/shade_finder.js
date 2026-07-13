document.addEventListener('DOMContentLoaded', function () {
    var quiz = document.getElementById('personalColorQuiz');
    if (!quiz) return;

    var profiles = JSON.parse(quiz.dataset.profiles || '{}');
    var products = JSON.parse(quiz.dataset.products || '[]');
    var steps = quiz.querySelectorAll('.quiz-step[data-step]');
    var progressDots = quiz.querySelectorAll('.progress-dot');
    var answers = {};
    var currentStep = 1;
    var totalSteps = 5;

    var categoryBonus = {
        spring: { blush: 5, lipstick: 4, base: 3 },
        summer: { blush: 5, lipstick: 4, base: 3 },
        autumn: { blush: 5, lipstick: 4, base: 3 },
        winter: { blush: 5, lipstick: 4, base: 3 }
    };

    function resolveSeason(data) {
        var warm = 0;
        var cool = 0;

        ['vein', 'fabric', 'jewelry'].forEach(function (key) {
            if (data[key] === 'warm') warm++;
            else cool++;
        });

        var undertone = warm >= 2 ? 'warm' : 'cool';
        var light = 0;
        if (data.sun === 'light') light++;
        if (data.contrast === 'soft') light++;
        var depth = light >= 1 ? 'light' : 'deep';

        if (undertone === 'warm' && depth === 'light') return 'spring';
        if (undertone === 'cool' && depth === 'light') return 'summer';
        if (undertone === 'warm' && depth === 'deep') return 'autumn';
        return 'winter';
    }

    function scoreProduct(product, profile, season) {
        var haystack = [
            product.name || '',
            product.shade || '',
            product.category || '',
            product.description || ''
        ].join(' ').toLowerCase();

        var score = 0;
        (profile.keywords || []).forEach(function (keyword) {
            if (haystack.indexOf(keyword.toLowerCase()) !== -1) {
                score += 10;
            }
        });

        var cat = (product.category || '').toLowerCase();
        if (categoryBonus[season] && categoryBonus[season][cat]) {
            score += categoryBonus[season][cat];
        }

        return score;
    }

    function getRecommendations(season, limit) {
        var profile = profiles[season];
        if (!profile) return [];

        var scored = products.map(function (product) {
            return {
                product: product,
                score: scoreProduct(product, profile, season)
            };
        });

        scored.sort(function (a, b) {
            if (b.score === a.score) {
                return (b.product.stock || 0) - (a.product.stock || 0);
            }
            return b.score - a.score;
        });

        var matched = scored.filter(function (item) { return item.score > 0; });
        var result = matched.slice(0, limit).map(function (item) { return item.product; });

        if (result.length < limit) {
            var ids = result.map(function (p) { return p.id; });
            scored.forEach(function (item) {
                if (result.length >= limit) return;
                if (ids.indexOf(item.product.id) === -1) {
                    result.push(item.product);
                    ids.push(item.product.id);
                }
            });
        }

        return result;
    }

    quiz.querySelectorAll('.quiz-option').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var step = this.closest('.quiz-step');
            step.querySelectorAll('.quiz-option').forEach(function (o) {
                o.classList.remove('selected');
            });
            this.classList.add('selected');

            var stepNum = parseInt(step.dataset.step, 10);
            var key = step.dataset.key;
            answers[key] = this.dataset.value;

            setTimeout(function () {
                if (stepNum < totalSteps) {
                    goToStep(stepNum + 1);
                } else {
                    showResult();
                }
            }, 280);
        });
    });

    function goToStep(step) {
        quiz.querySelectorAll('.quiz-step').forEach(function (s) {
            s.classList.remove('active');
        });
        quiz.querySelector('[data-step="' + step + '"]').classList.add('active');
        currentStep = step;
        updateProgress();
    }

    function updateProgress() {
        progressDots.forEach(function (dot, i) {
            dot.classList.toggle('active', i < currentStep);
        });
    }

    function renderProducts(list) {
        var grid = document.getElementById('pcProductGrid');
        var empty = document.getElementById('pcEmpty');
        grid.innerHTML = '';

        if (!list.length) {
            empty.hidden = false;
            return;
        }

        empty.hidden = true;
        list.forEach(function (product) {
            var card = document.createElement('div');
            card.className = 'product-card';
            var imageHtml = product.image_url
                ? '<img src="' + product.image_url + '" alt="' + escapeHtml(product.name) + '">'
                : '<span class="placeholder">💄</span>';

            card.innerHTML =
                '<a href="product_detail.php?id=' + product.id + '">' +
                    '<div class="product-card-image">' + imageHtml + '</div>' +
                    '<div class="product-card-body">' +
                        '<h3>' + escapeHtml(product.name) + '</h3>' +
                        (product.shade ? '<p class="product-shade">' + escapeHtml(product.shade) + '</p>' : '') +
                        '<p class="product-price">฿' + Number(product.price).toLocaleString('th-TH', { minimumFractionDigits: 2 }) + '</p>' +
                        '<span class="pc-stock-tag">คงเหลือ ' + product.stock + ' ชิ้น</span>' +
                    '</div>' +
                '</a>';
            grid.appendChild(card);
        });
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }

    function showResult() {
        quiz.querySelectorAll('.quiz-step').forEach(function (s) {
            s.classList.remove('active');
        });
        document.getElementById('quizResult').classList.add('active');
        progressDots.forEach(function (dot) {
            dot.classList.add('active');
        });

        var season = resolveSeason(answers);
        var profile = profiles[season];
        var recommendations = getRecommendations(season, 6);

        document.getElementById('pcName').textContent = profile.name_th;
        document.getElementById('pcDesc').textContent = profile.desc;

        var palette = document.getElementById('pcPalette');
        palette.innerHTML = '';
        (profile.palette || []).forEach(function (color) {
            var swatch = document.createElement('span');
            swatch.className = 'pc-swatch';
            swatch.style.backgroundColor = color;
            swatch.title = color;
            palette.appendChild(swatch);
        });

        var tips = document.getElementById('pcTips');
        tips.innerHTML = '';
        (profile.tips || []).forEach(function (tip) {
            var li = document.createElement('li');
            li.textContent = tip;
            tips.appendChild(li);
        });

        document.getElementById('pcStockNote').textContent =
            'แนะนำ ' + recommendations.length + ' รายการจากสินค้าที่มีในสต็อกตอนนี้';

        renderProducts(recommendations);
    }

    document.getElementById('restartQuiz').addEventListener('click', function () {
        Object.keys(answers).forEach(function (k) { delete answers[k]; });
        quiz.querySelectorAll('.quiz-option').forEach(function (o) {
            o.classList.remove('selected');
        });
        document.getElementById('pcProductGrid').innerHTML = '';
        document.getElementById('pcEmpty').hidden = true;
        currentStep = 1;
        goToStep(1);
    });
});
