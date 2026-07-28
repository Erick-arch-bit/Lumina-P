<h1>Users</h1>

<div id="user-list" hx-get="/users" hx-trigger="load" hx-swap="innerHTML">
    Loading...
</div>

<form hx-post="/users" hx-target="#user-list" hx-swap="beforeend">
    <input type="text" name="name" placeholder="New user" required>
    <button type="submit">Add</button>
</form>
