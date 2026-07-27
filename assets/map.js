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

function buildPopupContent(post) {
    const image = post.image_path
        ? `<img src="${escapeHtml(post.image_path)}" alt="" class="w-full h-32 object-cover rounded mb-2">`
        : '';
    return `
        ${image}
        <p class="text-sm mb-1">${escapeHtml(post.content)}</p>
        <p class="text-xs text-gray-500">${escapeHtml(post.user_name)} / ${escapeHtml(post.created_at)}</p>
    `;
}

fetch('api_select.php')
    .then((res) => res.json())
    .then((posts) => {
        posts.forEach((post) => {
            L.marker([post.latitude, post.longitude])
                .addTo(map)
                .bindPopup(buildPopupContent(post));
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
