
<x-layouts.app title="Students">

    <h1>Students</h1>

    <a href="{{ route('students.create') }}" class="btn">
        Create Student
    </a>

    <div class="form-group">
        <label for="student-search">Search Students</label>
        <input
            type="search"
            id="student-search"
            placeholder="Search students..."
        >
    </div>

    <p id="student-search-error" class="error" hidden></p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>

    <div id="student-pagination">
        <button
            type="button"
            id="student-previous"
            class="btn"
            disabled
        >
            Previous
        </button>

        <span id="student-page">
            Page 1
        </span>

        <button
            type="button"
            id="student-next"
            class="btn"
        >
            Next
        </button>
    </div>

    <script>
        const studentSearchInput = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const studentSearchError = document.querySelector('#student-search-error');

        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout = null;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderStudents(data) {
            let studentTableRows = '';

            if (!Array.isArray(data.students) || data.students.length === 0) {
                studentTableRows = `
                    <tr>
                        <td colspan="5">No students found.</td>
                    </tr>
                `;
                return studentTableRows;
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

            data.students.forEach((student) => {
                studentTableRows += `
                    <tr>
                        <td>${Number(student.id)}</td>
                        <td>${escapeHtml(student.name)}</td>
                        <td>${escapeHtml(student.email)}</td>
                        <td>${escapeHtml(student.phone)}</td>
                        <td>
                            <a href="/students/${Number(student.id)}">View</a>
                            <a href="/students/${Number(student.id)}/edit">Edit</a>
                            <form action="/students/${Number(student.id)}" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn">Delete</button>
                            </form>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentStudentPage, lastStudentPage) {
            const previousButton = document.querySelector('#student-previous');
            const nextButton = document.querySelector('#student-next');
            const pageLabel = document.querySelector('#student-page');

            previousButton.disabled = currentStudentPage <= 1;
            nextButton.disabled = currentStudentPage >= lastStudentPage;
            pageLabel.textContent = `Page ${currentStudentPage}`;
        }

        async function loadStudents(page = 1) {
            if (studentController) {
                studentController.abort();
            }

            studentController = new AbortController();
            studentSearchError.hidden = true;
            studentSearchError.textContent = '';

            try {
                const search = studentSearchInput.value.trim();
                const params = new URLSearchParams({ page });

                if (search !== '') {
                    params.set('search', search);
                }

                const response = await fetch(`/students/data?${params.toString()}`, {
                    signal: studentController.signal,
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const data = await response.json();

                studentTableBody.innerHTML = renderStudents(data);
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                studentSearchError.textContent = 'Unable to load students. Please try again.';
                studentSearchError.hidden = false;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        document
            .querySelector('#student-next')
            .addEventListener('click', function () {
                if (currentStudentPage < lastStudentPage) {
                    loadStudents(currentStudentPage + 1);
                }
            });

        document
            .querySelector('#student-previous')
            .addEventListener('click', function () {
                if (currentStudentPage > 1) {
                    loadStudents(currentStudentPage - 1);
                }
            });

        studentSearchInput.addEventListener('input', function () {
            clearTimeout(studentSearchTimeout);

            studentSearchTimeout = setTimeout(() => {
                loadStudents(1);
            }, 300);
        });
    </script>

</x-layouts.app>
