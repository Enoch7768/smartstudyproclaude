(() => {
  const csrf = () => document.querySelector('input[name="_csrf"]')?.value || '';
  const encode = value => {
    const bytes = new Uint8Array(value);
    let binary = '';
    bytes.forEach(byte => binary += String.fromCharCode(byte));
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
  };
  const decode = value => {
    const binary = atob(value.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - value.length % 4) % 4));
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return bytes;
  };
  const post = async (url, data) => {
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf()},
      body: JSON.stringify(data)
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || !result.ok) throw new Error(result.message || 'The security request could not be completed.');
    return result;
  };
  const creationOptions = options => ({
    ...options,
    challenge: decode(options.challenge),
    user: {...options.user, id: decode(options.user.id)},
    excludeCredentials: (options.excludeCredentials || []).map(item => ({...item, id: decode(item.id)}))
  });
  const requestOptions = options => ({
    ...options,
    challenge: decode(options.challenge),
    allowCredentials: (options.allowCredentials || []).map(item => ({...item, id: decode(item.id)}))
  });
  const registrationPayload = credential => ({
    id: credential.id,
    rawId: encode(credential.rawId),
    type: credential.type,
    response: {
      clientDataJSON: encode(credential.response.clientDataJSON),
      attestationObject: encode(credential.response.attestationObject),
      transports: credential.response.getTransports ? credential.response.getTransports() : []
    }
  });
  const assertionPayload = credential => ({
    id: credential.id,
    rawId: encode(credential.rawId),
    type: credential.type,
    response: {
      clientDataJSON: encode(credential.response.clientDataJSON),
      authenticatorData: encode(credential.response.authenticatorData),
      signature: encode(credential.response.signature),
      userHandle: credential.response.userHandle ? encode(credential.response.userHandle) : null
    }
  });
  const show = (node, message, error = false) => {
    if (!node) return;
    node.textContent = message;
    node.dataset.state = error ? 'error' : 'success';
  };
  document.querySelectorAll('[data-totp-start-reauth]').forEach(form => {
    form.addEventListener('submit', async event => {
      if (form.dataset.passkeyReauthDone === '1') return;
      event.preventDefault();
      const password = form.querySelector('input[name="current_password"]')?.value || '';
      const recovery = form.querySelector('input[name="mfa_code"]')?.value || '';
      const status = form.querySelector('[data-mfa-status]');
      if (!password) return show(status, 'Enter your current password first.', true);
      if (recovery) {
        form.dataset.passkeyReauthDone = '1';
        form.requestSubmit();
        return;
      }
      if (!window.PublicKeyCredential || !navigator.credentials?.get) return show(status, 'This browser does not support passkeys.', true);
      const submit = form.querySelector('button[type="submit"]');
      if (submit) submit.disabled = true;
      try {
        const options = await post('/account/security/passkeys/reauth/options', {current_password: password});
        const proof = await navigator.credentials.get({publicKey: requestOptions(options.options)});
        if (!proof) throw new Error('Passkey verification was cancelled.');
        await post('/account/security/passkeys/reauth/verify', {credential: assertionPayload(proof)});
        form.dataset.passkeyReauthDone = '1';
        form.requestSubmit();
      } catch (error) {
        show(status, error.message || 'Passkey verification failed.', true);
        if (submit) submit.disabled = false;
      }
    });
  });
  const register = document.querySelector('[data-passkey-register]');
  if (register) {
    register.addEventListener('click', async () => {
      const status = register.closest('section')?.querySelector('[data-passkey-register-status]');
      const password = document.querySelector('#passkey-password')?.value || '';
      const name = document.querySelector('#passkey-name')?.value || 'Passkey';
      if (!password) return show(status, 'Enter your current password first.', true);
      if (!window.PublicKeyCredential || !navigator.credentials?.create) return show(status, 'This browser does not support passkeys.', true);
      register.disabled = true;
      try {
        const settings = document.querySelector('[data-passkey-totp]');
        const mfaCode = document.querySelector('#passkey-mfa-code')?.value || '';
        if (settings?.dataset.passkeyReauth === '1' && !mfaCode) {
          const reauth = await post('/account/security/passkeys/reauth/options', {current_password: password});
          const proof = await navigator.credentials.get({publicKey: requestOptions(reauth.options)});
          if (!proof) throw new Error('Passkey verification was cancelled.');
          await post('/account/security/passkeys/reauth/verify', {credential: assertionPayload(proof)});
        }
        const result = await post('/account/security/passkeys/options', {current_password: password, mfa_code: mfaCode});
        const credential = await navigator.credentials.create({publicKey: creationOptions(result.options)});
        if (!credential) throw new Error('Passkey creation was cancelled.');
        await post('/account/security/passkeys', {credential: registrationPayload(credential), name});
        show(status, 'Passkey added. Save any recovery codes shown on this page.');
        window.location.reload();
      } catch (error) {
        show(status, error.message || 'Passkey setup failed.', true);
      } finally {
        register.disabled = false;
      }
    });
  }
  document.querySelectorAll('[data-passkey-remove-reauth]').forEach(form => {
    form.addEventListener('submit', async event => {
      if (form.dataset.passkeyReauthDone === '1') return;
      event.preventDefault();
      const password = form.querySelector('input[name="current_password"]')?.value || '';
      const recovery = form.querySelector('input[name="code"]')?.value || '';
      const status = form.querySelector('[data-mfa-status]');
      if (!password) return show(status, 'Enter your current password first.', true);
      if (recovery) {
        form.dataset.passkeyReauthDone = '1';
        form.requestSubmit();
        return;
      }
      if (!window.PublicKeyCredential || !navigator.credentials?.get) return show(status, 'This browser does not support passkeys.', true);
      const submit = form.querySelector('button[type="submit"]');
      if (submit) submit.disabled = true;
      try {
        const options = await post('/account/security/passkeys/reauth/options', {current_password: password});
        const proof = await navigator.credentials.get({publicKey: requestOptions(options.options)});
        if (!proof) throw new Error('Passkey verification was cancelled.');
        await post('/account/security/passkeys/reauth/verify', {credential: assertionPayload(proof)});
        form.dataset.passkeyReauthDone = '1';
        form.requestSubmit();
      } catch (error) {
        show(status, error.message || 'Passkey verification failed.', true);
        if (submit) submit.disabled = false;
      }
    });
  });
  const login = document.querySelector('[data-passkey-login]');
  if (login) {
    login.addEventListener('click', async () => {
      const status = document.querySelector('[data-mfa-status]');
      if (!window.PublicKeyCredential || !navigator.credentials?.get) return show(status, 'This browser does not support passkeys.', true);
      login.disabled = true;
      try {
        const result = await post('/mfa/passkey/options', {});
        const credential = await navigator.credentials.get({publicKey: requestOptions(result.options)});
        if (!credential) throw new Error('Passkey sign-in was cancelled.');
        const verified = await post('/mfa/passkey/verify', {credential: assertionPayload(credential)});
        if (verified.redirect) window.location.assign(verified.redirect);
      } catch (error) {
        show(status, error.message || 'Passkey sign-in failed. You can use an authenticator code instead.', true);
      } finally {
        login.disabled = false;
      }
    });
  }
})();
