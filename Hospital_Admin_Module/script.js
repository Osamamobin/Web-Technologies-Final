(function () {
    "use strict";

    var searchInput = document.getElementById('user-search');
    var usersTable = document.getElementById('users-table');
    var message = document.getElementById('user-search-message');

    if (!searchInput || !usersTable || !message) {
        return;
    }

    var csrfToken = usersTable.getAttribute('data-csrf-token') || '';
    var latestRequestNumber = 0;

    function addCell(row, value) {
        var cell = document.createElement('td');
        cell.textContent = value === null || value === undefined ? '' : String(value);
        row.appendChild(cell);
        return cell;
    }

    function addHiddenInput(form, name, value) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = String(value);
        form.appendChild(input);
    }

    function renderUsers(users) {
        while (usersTable.firstChild) {
            usersTable.removeChild(usersTable.firstChild);
        }

        if (!users.length) {
            var emptyRow = document.createElement('tr');
            var emptyCell = document.createElement('td');
            emptyCell.colSpan = 6;
            emptyCell.textContent = 'No matching users found.';
            emptyRow.appendChild(emptyCell);
            usersTable.appendChild(emptyRow);
            return;
        }

        users.forEach(function (user) {
            var row = document.createElement('tr');
            addCell(row, user.name);
            addCell(row, user.email);
            addCell(row, user.role);
            addCell(row, user.department);
            addCell(row, Number(user.status) === 1 ? 'Active' : 'Inactive');

            var actionCell = document.createElement('td');
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = 'process_user.php';
            addHiddenInput(form, 'csrf_token', csrfToken);
            addHiddenInput(form, 'id', user.id);
            addHiddenInput(form, 'status', Number(user.status) === 1 ? 0 : 1);
            addHiddenInput(form, 'return_page', 'users');

            var button = document.createElement('button');
            button.type = 'submit';
            button.textContent = Number(user.status) === 1 ? 'Deactivate' : 'Activate';
            form.appendChild(button);
            actionCell.appendChild(form);
            row.appendChild(actionCell);
            usersTable.appendChild(row);
        });
    }

    function searchUsers() {
        var requestNumber = ++latestRequestNumber;
        var xhr = new XMLHttpRequest();
        var query = encodeURIComponent(searchInput.value.trim());
        xhr.open('GET', 'search_users.php?q=' + query, true);
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.onload = function () {
            if (requestNumber !== latestRequestNumber) {
                return;
            }

            if (xhr.status < 200 || xhr.status >= 300) {
                message.textContent = 'Search failed (HTTP ' + xhr.status + '). Try again.';
                return;
            }

            var users;
            try {
                users = JSON.parse(xhr.responseText);
            } catch (error) {
                message.textContent = 'Server returned an invalid JSON response.';
                return;
            }

            if (!Array.isArray(users)) {
                message.textContent = 'Unexpected response from the server.';
                return;
            }

            message.textContent = users.length + ' user(s) found.';
            renderUsers(users);
        };

        xhr.onerror = function () {
            if (requestNumber === latestRequestNumber) {
                message.textContent = 'Network error. Check your connection and try again.';
            }
        };

        xhr.send();
    }

    searchInput.addEventListener('input', searchUsers);
}());
