<?php if (!defined('ABSPATH')) exit; ?>
<section class="ink-business-form-section" id="business-request">
    <div class="ink-business-form-intro">
        <span class="eyebrow">Обсудим ваши задачи</span>
        <h2>Получить предложение для бизнеса</h2>
        <p>Расскажите о компании и парке техники. Подготовим условия поставки, обслуживания и документооборота под ваши задачи.</p>
        <div class="ink-business-form-contacts">
            <span>Можно сразу позвонить</span>
            <a href="tel:+79259455565">+7 925 945 5565</a>
        </div>
    </div>
    <form class="ink-business-form" id="ink-business-lead-form">
        <div class="ink-business-form-grid">
            <label>Ваше имя *<input type="text" name="name" autocomplete="name" placeholder="Как к вам обращаться" required></label>
            <label>Компания *<input type="text" name="company" autocomplete="organization" placeholder="Название организации или ИП" required></label>
            <label>Телефон *<input type="tel" name="phone" autocomplete="tel" placeholder="+7 900 000-00-00" required></label>
            <label>Email<input type="email" name="email" autocomplete="email" placeholder="name@company.ru"></label>
            <label>ИНН<input type="text" name="inn" inputmode="numeric" pattern="[0-9]{10,12}" placeholder="10 или 12 цифр"></label>
            <label>Комментарий<textarea name="message" rows="4" placeholder="Количество принтеров, интересующие товары или услуги"></textarea></label>
        </div>
        <input class="ink-lead-honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <label class="ink-lead-terms"><input type="checkbox" name="terms" value="1" required> Согласен на обработку персональных данных в соответствии с <a href="<?php echo esc_url(home_url('/politika-konfidencialnosti/')); ?>" target="_blank" rel="noopener">Политикой конфиденциальности</a> и принимаю <a href="<?php echo esc_url(home_url('/polzovatelskoe-soglashenie/')); ?>" target="_blank" rel="noopener">Пользовательское соглашение</a>.</label>
        <button class="ink-lead-submit" type="submit">Отправить заявку <span>→</span></button>
        <div class="ink-lead-status" role="status" aria-live="polite"></div>
    </form>
</section>
