<ul>
    <?php foreach ($users as $user): ?>
        <li>
            <a href="/users/<?= $user['id'] ?>"
               hx-get="/users/<?= $user['id'] ?>"
               hx-target="#main-content"
               hx-push-url="true">
                <?= $user['name'] ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
