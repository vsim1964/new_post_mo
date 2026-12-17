<?php
declare(strict_types=1);
?><?php render_page_region($regions,'after_content','region-after-content'); ?>
</main>
<?php if(!empty($regions['right'])): ?><aside class="region-right" data-region="right" aria-label="Правая колонка"><?= $regions['right'] ?></aside><?php endif; ?>
<?php if(!empty($regions['left'])||!empty($regions['right'])): ?></div><?php endif; ?>
<?php render_page_region($regions,'page_bottom','wrap region-page-bottom'); ?>
<?php render_page_region($regions,'footer','wrap region-footer'); ?>
<footer class="postmo-footer">
    <div class="wrap">
        <div class="postmo-footer-content">
            <section class="postmo-footer-section">
                <h2>О проекте</h2>
                <p>Postmodern - платформа для изучения философии постмодернизма.</p>
                <p>«Повелители хаоса» - авторский цикл Владимира Симиненко. Тексты и дополнительные материалы</p>
            </section>
            <section class="postmo-footer-section">
                <h2>Контакты</h2>
                <p>Email: info@postmo.ru</p>
            </section>
            <section class="postmo-footer-section">
                <h2>Социальные сети</h2>
                <div class="postmo-footer-social">
                    <a href="https://vk.com/ru_rus_man">VK</a>
                    <a href="https://t.me/vsimi">Telegram</a>
                </div>
            </section>
        </div>
        <div class="postmo-footer-bottom">
            <p>&copy; <?= e(date('Y')) ?> План, идеи, тексты - Владимир Симиненко. Все права защищены. Иллюстрации выполнены chatGPT</p>
            <p>&copy; <?= e(date('Y')) ?> Консультативная и техническая поддержка, грамматическая и стилистическая правка, поиск и фактчекинг:</p>
            <p>chatGPT, Gemini, Grok, DeepSeek, Claude, Le Chat, Perplexity</p>
        </div>
    </div>
</footer>
</body>
</html>
