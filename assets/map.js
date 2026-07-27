// 鵠沼海岸周辺を中心に表示する（本アプリの投稿対象エリア）
const map = L.map('map').setView([35.3192, 139.4735], 15);

L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
}).addTo(map);

// DBの値をそのままpopupのHTMLに埋めるとXSSになるため、表示直前に必ずエスケープする
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

const currentUserId = Number(document.body.dataset.userId);
const isAdmin = document.body.dataset.isAdmin === '1';

function buildPopupContent(post) {
    const image = post.image_path
        ? `<img src="${escapeHtml(post.image_path)}" alt="" class="w-full h-32 object-cover rounded mb-2">`
        : '';
    const actions = (isAdmin || Number(post.user_id) === currentUserId)
        ? `
        <div class="flex space-x-3 mt-2">
            <button type="button" class="post-edit-btn text-xs text-blue-600 hover:underline">編集</button>
            <button type="button" class="post-delete-btn text-xs text-red-600 hover:underline">削除</button>
        </div>
        `
        : '';
    return `
        ${image}
        <p class="text-sm mb-1">${escapeHtml(post.content)}</p>
        <p class="text-xs text-gray-500">${escapeHtml(post.user_name)} / ${escapeHtml(post.created_at)}</p>
        ${actions}
    `;
}

fetch('api_select.php')
    .then((res) => res.json())
    .then((posts) => {
        posts.forEach((post) => {
            const popup = L.popup().setContent(buildPopupContent(post));
            const marker = L.marker([post.latitude, post.longitude])
                .addTo(map)
                .bindPopup(popup);

            marker.on('popupopen', (e) => {
                const el = e.popup.getElement();
                el.querySelector('.post-edit-btn')?.addEventListener('click', () => {
                    openEditModal(post);
                });
                el.querySelector('.post-delete-btn')?.addEventListener('click', () => {
                    if (confirm('この投稿を削除しますか？')) {
                        deletePostId.value = post.id;
                        deleteForm.submit();
                    }
                });
            });
        });
    });

const postModal = document.getElementById('post-modal');
const postLatitudeInput = document.getElementById('post-latitude');
const postLongitudeInput = document.getElementById('post-longitude');

function openPostModal(lat, lng) {
    postLatitudeInput.value = lat;
    postLongitudeInput.value = lng;
    postModal.classList.remove('hidden');
    postModal.classList.add('flex');
}

function closePostModal() {
    postModal.classList.add('hidden');
    postModal.classList.remove('flex');
}

map.on('click', (e) => {
    openPostModal(e.latlng.lat, e.latlng.lng);
});

document.getElementById('post-modal-cancel').addEventListener('click', closePostModal);

const editModal = document.getElementById('edit-modal');
const editPostId = document.getElementById('edit-post-id');
const editPostContent = document.getElementById('edit-post-content');
const editPostLatitude = document.getElementById('edit-post-latitude');
const editPostLongitude = document.getElementById('edit-post-longitude');
const editPostCurrentImageWrap = document.getElementById('edit-post-current-image-wrap');
const editPostCurrentImage = document.getElementById('edit-post-current-image');
const editPostImageInput = document.getElementById('edit-post-image');
const deleteForm = document.getElementById('delete-form');
const deletePostId = document.getElementById('delete-post-id');

function openEditModal(post) {
    editPostId.value = post.id;
    editPostContent.value = post.content;
    editPostLatitude.value = post.latitude;
    editPostLongitude.value = post.longitude;
    editPostImageInput.value = '';
    if (post.image_path) {
        editPostCurrentImage.src = post.image_path;
        editPostCurrentImageWrap.classList.remove('hidden');
    } else {
        editPostCurrentImage.src = '';
        editPostCurrentImageWrap.classList.add('hidden');
    }
    editModal.classList.remove('hidden');
    editModal.classList.add('flex');
}

function closeEditModal() {
    editModal.classList.add('hidden');
    editModal.classList.remove('flex');
}

document.getElementById('edit-modal-cancel').addEventListener('click', closeEditModal);

// 更新前に選択した画像をプレビューし、差し替わったことがその場でわかるようにする
editPostImageInput.addEventListener('change', () => {
    const file = editPostImageInput.files[0];
    if (!file) {
        return;
    }
    editPostCurrentImage.src = URL.createObjectURL(file);
    editPostCurrentImageWrap.classList.remove('hidden');
});
