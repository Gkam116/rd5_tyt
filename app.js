const API = 'api/';

let currentUser = null;
let currentChat = null; // { type: 'contact' | 'group', id, name }

/* ---------- Утилиты ---------- */
async function api(path, options = {}) {
  const res = await fetch(API + path, {
    credentials: 'include',
    ...options
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || 'Ошибка запроса');
  return data;
}

function showScreen(id) {
  document.getElementById('authScreen').classList.toggle('hidden', id !== 'auth');
  document.getElementById('app').classList.toggle('hidden', id !== 'app');
}

/* ---------- Авторизация ---------- */
let authMode = 'login';

document.getElementById('tabLogin').onclick = () => {
  authMode = 'login';
  document.getElementById('tabLogin').classList.add('active');
  document.getElementById('tabRegister').classList.remove('active');
};
document.getElementById('tabRegister').onclick = () => {
  authMode = 'register';
  document.getElementById('tabRegister').classList.add('active');
  document.getElementById('tabLogin').classList.remove('active');
};

document.getElementById('authSubmit').onclick = async () => {
  const nick = document.getElementById('authNick').value.trim();
  const pass = document.getElementById('authPass').value;
  const errEl = document.getElementById('authError');
  errEl.textContent = '';

  try {
    const fd = new FormData();
    fd.append('nickname', nick);
    fd.append('password', pass);
    await api(`auth.php?action=${authMode}`, { method: 'POST', body: fd });
    await initApp();
  } catch (e) {
    errEl.textContent = e.message;
  }
};

document.getElementById('logoutBtn').onclick = async () => {
  await api('auth.php?action=logout');
  location.reload();
};

/* ---------- Инициализация приложения ---------- */
async function initApp() {
  try {
    currentUser = await api('auth.php?action=me');
  } catch {
    showScreen('auth');
    return;
  }
  showScreen('app');

  document.getElementById('myNick').textContent = currentUser.nickname;
  document.getElementById('myAvatar').src =
    currentUser.avatar || 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40"><rect width="40" height="40" fill="%23667eea"/><text x="50%" y="55%" text-anchor="middle" fill="white" font-size="18" font-family="sans-serif">' +
    encodeURIComponent(currentUser.nickname[0].toUpperCase()) + '</text></svg>';

  await loadContacts();
  await loadGroups();
}

/* ---------- Контакты ---------- */
async function loadContacts() {
  const contacts = await api('contacts.php?action=list');
  const list = document.getElementById('contactsList');
  list.innerHTML = '';

  contacts.forEach(c => {
    const el = document.createElement('div');
    el.className = 'list-item';
    el.innerHTML = `
      <img class="avatar" src="${c.avatar || defaultAvatar(c.nickname)}" alt="">
      <span class="name">${escapeHtml(c.nickname)}</span>
    `;
    el.onclick = () => openChat('contact', c.id, c.nickname);
    list.appendChild(el);
  });
}

document.getElementById('addContactBtn').onclick = async () => {
  const nick = document.getElementById('addContactInput').value.trim();
  if (!nick) return;
  try {
    const fd = new FormData();
    fd.append('nickname', nick);
    await api('contacts.php?action=add', { method: 'POST', body: fd });
    document.getElementById('addContactInput').value = '';
    await loadContacts();
  } catch (e) { alert(e.message); }
};

/* ---------- Группы ---------- */
async function loadGroups() {
  const groups = await api('groups.php?action=list');
  const list = document.getElementById('groupsList');
  list.innerHTML = '';

  groups.forEach(g => {
    const el = document.createElement('div');
    el.className = 'list-item';
    el.innerHTML = `
      <img class="avatar" src="${g.avatar || defaultAvatar(g.name)}" alt="">
      <span class="name">${escapeHtml(g.name)}</span>
    `;
    el.onclick = () => openChat('group', g.id, g.name);
    list.appendChild(el);
  });
}

document.getElementById('createGroupBtn').onclick = async () => {
  const name = document.getElementById('newGroupInput').value.trim();
  if (!name) return;
  try {
    const fd = new FormData();
    fd.append('name', name);
    await api('groups.php?action=create', { method: 'POST', body: fd });
    document.getElementById('newGroupInput').value = '';
    await loadGroups();
  } catch (e) { alert(e.message); }
};

/* ---------- Чат ---------- */
async function openChat(type, id, name) {
  currentChat = { type, id, name };
  document.getElementById('chatTitle').textContent = name;
  document.getElementById('msgInput').disabled = false;
  document.getElementById('sendBtn').disabled = false;

  document.querySelectorAll('.list-item').forEach(el => el.classList.remove('active'));

  await loadMessages();
}

async function loadMessages() {
  if (!currentChat) return;
  const param = currentChat.type === 'contact'
    ? `receiver_id=${currentChat.id}`
    : `group_id=${currentChat.id}`;
  const messages = await api(`messages.php?action=history&${param}`);

  const container = document.getElementById('messages');
  container.innerHTML = '';

  messages.forEach(m => container.appendChild(renderMessage(m)));
  container.scrollTop = container.scrollHeight;
}

function renderMessage(m) {
  const el = document.createElement('div');
  const isOut = m.sender_id == currentUser.id;
  el.className = `message ${isOut ? 'outgoing' : 'incoming'}`;

  let html = '';
  if (!isOut && currentChat.type === 'group') {
    html += `<div class="sender">${escapeHtml(m.sender_name)}</div>`;
  }

  if (m.text) html += escapeHtml(m.text);

  if (m.file_path) {
    if (m.file_type === 'image') {
      html += `<img src="${m.file_path}" alt="фото">`;
    } else if (m.file_type === 'video') {
      html += `<video src="${m.file_path}" controls></video>`;
    } else if (m.file_type === 'audio') {
      html += `<audio src="${m.file_path}" controls></audio>`;
    } else {
      html += `<a href="${m.file_path}" target="_blank">📎 Скачать файл</a>`;
    }
  }

  html += `<span class="time">${formatTime(m.created_at)}</span>`;
  el.innerHTML = html;
  return el;
}

/* ---------- Отправка ---------- */
document.getElementById('sendBtn').onclick = sendMessage;
document.getElementById('msgInput').addEventListener('keypress', e => {
  if (e.key === 'Enter') sendMessage();
});

async function sendMessage() {
  if (!currentChat) return;
  const input = document.getElementById('msgInput');
  const text = input.value.trim();
  if (!text) return;

  const fd = new FormData();
  if (currentChat.type === 'contact') fd.append('receiver_id', currentChat.id);
  else fd.append('group_id', currentChat.id);
  fd.append('text', text);

  try {
    await api('messages.php?action=send', { method: 'POST', body: fd });
    input.value = '';
    await loadMessages();
  } catch (e) { alert(e.message); }
}

/* ---------- Файлы ---------- */
document.getElementById('fileInput').onchange = async (e) => {
  const file = e.target.files[0];
  if (!file || !currentChat) return;

  const fd = new FormData();
  fd.append('file', file);

  try {
    const uploaded = await api('upload.php', { method: 'POST', body: fd });

    const sendFd = new FormData();
    if (currentChat.type === 'contact') sendFd.append('receiver_id', currentChat.id);
    else sendFd.append('group_id', currentChat.id);
    sendFd.append('file_path', uploaded.file_path);
    sendFd.append('file_type', uploaded.file_type);

    await api('messages.php?action=send', { method: 'POST', body: sendFd });
    await loadMessages();
  } catch (err) { alert(err.message); }

  e.target.value = '';
};

/* ---------- Вспомогательные ---------- */
function defaultAvatar(name) {
  const letter = (name || '?')[0].toUpperCase();
  return 'data:image/svg+xml,' + encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40">
       <rect width="40" height="40" fill="#667eea"/>
       <text x="50%" y="55%" text-anchor="middle" fill="white"
             font-size="18" font-family="sans-serif">${letter}</text>
     </svg>`
  );
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

function formatTime(ts) {
  const d = new Date(ts.replace(' ', 'T'));
  return d.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
}

/* ---------- Старт ---------- */
initApp();