@props(['type'])
@php
    $isHall = $type === 'hall';
    $localPath = $isHall ? 'images/hall.jpg' : 'images/computer.jpg';
    $remoteUrl = $isHall
        ? 'https://images.pexels.com/photos/6125337/pexels-photo-6125337.jpeg?auto=compress&cs=tinysrgb&w=640'
        : 'https://images.pexels.com/photos/1038916/pexels-photo-1038916.jpeg?auto=compress&cs=tinysrgb&w=640';
    $photoUrl = is_file(public_path($localPath)) ? asset($localPath) : $remoteUrl;
@endphp
<div class="resource-art">
    <picture>
        <img src="{{ $photoUrl }}" alt="{{ $isHall ? 'Пример игрового зала' : 'Пример игрового ПК' }}" loading="lazy" referrerpolicy="no-referrer" width="240" height="160">
    </picture>
    <small>Пример оборудования</small>
</div>
