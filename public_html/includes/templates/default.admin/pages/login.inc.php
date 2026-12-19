<style>
html {
  background: #f8f8f8;
}

body {
  display: flex;
  width: 100vw;
  height: 100vh;
  background: url({snippet:template_path}images/background.svg);
  background-size: cover;
}
html.dark-mode body {
  background: #1a2133;
}

#box-login {
  width: 360px;
  margin: auto;
  border-radius: var(--border-radius);
  box-shadow: 0px 2px 5px rgba(0, 0, 0, .1);
  animation: login-fade-in-up 300ms cubic-bezier(0.22, 1, 0.36, 1) backwards;
  transition: opacity 200ms ease-in;
}
#box-login.pending {
  opacity: .6;
  pointer-events: none;
}
#box-login .card-header a {
  display: block;
}
#box-login .card-header img {
  margin: 0 auto;
  max-width: 250px;
  max-height: 100px;
}
#box-login .card-footer {
  border-end-start-radius: var(--border-radius);
  border-end-end-radius: var(--border-radius);
}

/* Subtle fade and rise, the way most sign in screens behave */
@keyframes login-fade-in-up {
  from { opacity: 0; transform: translateY(10px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Spinner shown in the button while the sign in request is in flight */
#box-login .spinner-border {
  display: inline-block;
  width: 1em;
  height: 1em;
  vertical-align: -.125em;
  border: .2em solid currentColor;
  border-right-color: transparent;
  border-radius: 50%;
  animation: spin .6s linear infinite;
}

@media (prefers-reduced-motion: reduce) {
  #box-login {
    animation: none;
  }
}
</style>

<div id="box-login" class="card">
  <div class="card-header text-center">
    <a href="<?php echo document::href_ilink(''); ?>"><img src="<?php echo document::href_link(WS_DIR_TEMPLATE . 'images/logotype.svg'); ?>" alt="<?php echo settings::get('store_name'); ?>"></a>
  </div>

  <?php echo functions::form_draw_form_begin('login_form', 'post'); ?>
    <?php echo functions::form_draw_hidden_field('login', 'true'); ?>
    <?php echo functions::form_draw_hidden_field('redirect_url', true); ?>

    <div class="card-body">

      {snippet:notices}

      <h1><?php echo language::translate('title_sign_in', 'Sign In'); ?></h1>

      <div class="form-group">
        <?php echo functions::form_draw_username_field('username', true, 'placeholder="'. language::translate('title_username', 'Username') .'"'); ?>
      </div>

      <div class="form-group">
        <?php echo functions::form_draw_password_field('password', '', 'placeholder="'. language::translate('title_password', 'Password') .'" autocomplete="current-password"'); ?>
      </div>

      <div class="form-group checkbox text-center">
        <label><?php echo functions::form_draw_checkbox('remember_me', '1'); ?> <?php echo language::translate('title_remember_me', 'Remember Me'); ?></label>
      </div>
    </div>

    <div class="card-footer">
      <div class="row">
        <div class="col-md-6 text-start">
          <a class="btn btn-hover-outline btn-lg" href="<?php echo document::href_ilink(''); ?>">
            <?php echo functions::draw_fonticon((language::$selected['direction'] == 'rtl') ? 'fa-chevron-right' : 'fa-chevron-left'); ?> <?php echo language::translate('title_go_to_frontend', 'Go To Frontend'); ?>
          </a>
        </div>
        <div class="col-md-6 text-end">
          <?php echo functions::form_draw_button('login', language::translate('title_login', 'Login'), 'submit', 'class="btn btn-default btn-lg" data-pending-label="'. functions::escape_html(language::translate('title_signing_in', 'Signing In')) .'"'); ?>
        </div>
      </div>
    </div>

  <?php echo functions::form_draw_form_end(); ?>
</div>

<script>
  if ($('input[name="username"]').val() == '') {
    $('input[name="username"]').focus();
  } else {
    $('input[name="password"]').focus();
  }

  $('form[name="login_form"]').on('submit', function() {
    $('button[name="login"]').prop('disabled', true)
      .attr('aria-busy', 'true')
      .html('<span class="spinner-border" aria-hidden="true"></span> ' + $('button[name="login"]').data('pending-label'));
    $('input[name="username"]').prop('readonly', true);
    $('input[name="password"]').prop('readonly', true);
    $('#box-login').addClass('pending');
  });
</script>
