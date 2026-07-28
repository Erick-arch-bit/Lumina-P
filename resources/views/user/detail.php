<h1><?= $user['name'] ?></h1>
<p>ID: <?= $user['id'] ?></p>
<a href="/users" hx-get="/users" hx-target="#main-content" hx-push-url="true">Back</a>
