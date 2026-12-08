const list = document.getElementById('list');
const message = document.getElementById('message');
let todos = [];
let editingId = null;

// One helper for every API call
async function api(url, method = 'GET', body) {
  const res = await fetch(url, {
    method,
    headers: body ? { 'Content-Type': 'application/json' } : {},
    body: body ? JSON.stringify(body) : undefined,
  });
  const data = res.status === 204 ? null : await res.json();
  if (!res.ok) throw new Error(data.error);
  return data;
}

// Run an action, redraw the list, show any error
async function run(action) {
  message.textContent = '';
  try {
    await action();
    render();
  } catch (error) {
    render();
    message.textContent = error.message;
  }
}

// Create an element (textContent keeps user text safe)
function el(tag, props = {}, ...children) {
  const node = Object.assign(document.createElement(tag), props);
  node.append(...children);
  return node;
}

const replace = (updated) => { todos = todos.map(t => t.id === updated.id ? updated : t); };

function render() {
  list.replaceChildren(...todos.map(todo => todo.id === editingId ? editRow(todo) : viewRow(todo)));
  if (!todos.length) list.append(el('p', { textContent: 'No todos yet. Add one above.' }));
}

function viewRow(todo) {
  const url = `/api/todos/${todo.id}`;
  const box = el('input', { type: 'checkbox', checked: todo.is_completed, ariaLabel: 'Mark as done' });
  box.onchange = () => run(async () => replace(await api(url, 'PATCH', { is_completed: box.checked })));

  const edit = el('button', { textContent: 'Edit', className: 'plain' });
  edit.onclick = () => { editingId = todo.id; render(); };

  const remove = el('button', { textContent: 'Delete', className: 'plain' });
  remove.onclick = () => run(async () => {
    await api(url, 'DELETE');
    todos = todos.filter(t => t.id !== todo.id);
  });

  const text = el('div', { className: 'text' },
    el('strong', { textContent: todo.title }),
    el('p', { textContent: todo.description || '' }));

  return el('li', { className: todo.is_completed ? 'done' : '' }, box, text, edit, remove);
}

function editRow(todo) {
  const title = el('input', { value: todo.title, maxLength: 255, required: true });
  const description = el('textarea', { value: todo.description || '' });
  const cancel = el('button', { type: 'button', textContent: 'Cancel', className: 'plain' });
  cancel.onclick = () => { editingId = null; render(); };

  const form = el('form', { className: 'edit' }, title, description,
    el('button', { textContent: 'Save' }), cancel);

  form.onsubmit = async (event) => {
    event.preventDefault();
    message.textContent = '';
    try {
      replace(await api(`/api/todos/${todo.id}`, 'PATCH', { title: title.value, description: description.value }));
      editingId = null;
      render();
    } catch (error) {
      message.textContent = error.message; // keep what the user typed
    }
  };
  return el('li', {}, form);
}

document.getElementById('add-form').onsubmit = (event) => {
  event.preventDefault();
  const form = event.target;
  run(async () => {
    const todo = await api('/api/todos', 'POST', {
      title: document.getElementById('title').value,
      description: document.getElementById('description').value,
    });
    todos.unshift(todo);
    form.reset();
  });
};

run(async () => { todos = await api('/api/todos'); });
