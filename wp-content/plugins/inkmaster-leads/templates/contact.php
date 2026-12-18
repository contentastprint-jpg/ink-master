<?php if (!defined('ABSPATH')) exit; ?>
<section class="ink-contact-form-section">
    <div class="ink-contact-form-intro">
        <span class="eyebrow">Обратная связь</span>
        <h1>Задать вопрос</h1>
        <p>Выберите тему и оставьте контакты. Поможем с товаром, заказом, совместимостью, сервисом или документами.</p>
        <div class="ink-contact-form-note">Поля со звёздочкой обязательны для заполнения.</div>
    </div>
    <form class="ink-contact-form" id="ink-contact-message-form">
        <label>Тема обращения *
            <select name="subject" required>
                <option value="">Выберите тему</option>
                <option>Подбор товара</option>
                <option>Заказ и доставка</option>
                <option>Сервис и заправка</option>
                <option>Документы для юрлиц</option>
                <option>Другое</option>
            </select>
        </label>
        <fieldset class="ink-contact-type">
            <legend>Вы обращаетесь как</legend>
            <label><input type="radio" name="account_type" value="individual" checked> Физическое лицо</label>
            <label><input type="radio" name="account_type" value="legal"> Юридическое лицо</label>
        </fieldset>
        <div class="ink-contact-company" hidden>
            <label class="ink-org-search">Название организации или ИП *
                <input type="text" name="company" autocomplete="off" aria-autocomplete="list" aria-controls="contact-org-suggestions">
                <div class="ink-org-suggestions" id="contact-org-suggestions" role="listbox" hidden></div>
                <small class="ink-org-help">Начните вводить название или ИНН — данные подставятся из ЕГРЮЛ</small>
            </label>
            <div class="ink-contact-form-grid">
                <label>ИНН<input type="text" name="inn" inputmode="numeric"></label>
                <label>КПП<input type="text" name="kpp" inputmode="numeric"></label>
                <label>ОГРН / ОГРНИП<input type="text" name="ogrn" inputmode="numeric"></label>
                <label>Юридический адрес<input type="text" name="legal_address"></label>
            </div>
        </div>
        <div class="ink-contact-form-grid">
            <label>Ваше имя *<input type="text" name="name" autocomplete="name" required></label>
            <label>Телефон *<input type="tel" name="phone" autocomplete="tel" required></label>
            <label>Email *<input type="email" name="email" autocomplete="email" required></label>
            <label class="ink-contact-message-label">Сообщение *<textarea name="message" rows="6" placeholder="Опишите ваш вопрос" required></textarea></label>
        </div>
        <input class="ink-lead-honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <label class="ink-lead-terms"><input type="checkbox" name="terms" value="1" required><span class="ink-consent-text">Согласен на обработку персональных данных в соответствии с <a href="<?php echo esc_url(home_url('/politika-konfidencialnosti/')); ?>" target="_blank" rel="noopener">Политикой конфиденциальности</a> и принимаю <a href="<?php echo esc_url(home_url('/polzovatelskoe-soglashenie/')); ?>" target="_blank" rel="noopener">Пользовательское соглашение</a>.</span></label>
        <button class="ink-lead-submit" type="submit">Отправить сообщение <span>→</span></button>
        <div class="ink-lead-status" role="status" aria-live="polite"></div>
    </form>
</section>
