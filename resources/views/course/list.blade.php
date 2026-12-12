<x-layouts.app title="Courses">
    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
        >
    </div>

    <p id="course-search-error" class="error" hidden></p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                @if(auth()->user()->isAdmin())
                    <th>Owner</th>
                @endif
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    @if(auth()->user()->isAdmin())
                        <td>{{ $course->user->name }}</td>
                    @endif
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($course->difficulty) }}">{{ $course->difficulty }}</span>
                    </td>
                    <td>
                        @if($course->is_active)
                            <span class="badge badge-active">Yes</span>
                        @else
                            <span class="badge badge-inactive">No</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}" class="btn btn-secondary btn-sm">View</a>
                        <a href="{{ route('courses.edit', $course) }}" class="btn btn-secondary btn-sm">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->isAdmin() ? 8 : 7 }}">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const courseSearchError = document.querySelector('#course-search-error');
        const isAdmin = @json(auth()->user()->isAdmin());
        const emptyColspan = isAdmin ? 8 : 7;

        let searchTimeout;
        let courseController = null;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function buildTableRow(course) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
            const difficulty = String(course.difficulty ?? '');
            const difficultyClass = escapeHtml(difficulty.toLowerCase());
            const activeBadge = course.is_active
                ? '<span class="badge badge-active">Yes</span>'
                : '<span class="badge badge-inactive">No</span>';
            const ownerCell = isAdmin
                ? `<td>${escapeHtml(course.user?.name ?? '')}</td>`
                : '';

            return `
                <tr>
                    <td>${Number(course.id)}</td>
                    <td>${escapeHtml(course.name)}</td>
                    ${ownerCell}
                    <td>${Number(course.duration)} weeks</td>
                    <td>${Number(course.fee).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    <td>
                        <span class="badge badge-${difficultyClass}">${escapeHtml(difficulty)}</span>
                    </td>
                    <td>${activeBadge}</td>
                    <td>
                        <a href="/courses/${Number(course.id)}" class="btn btn-secondary btn-sm">View</a>
                        <a href="/courses/${Number(course.id)}/edit" class="btn btn-secondary btn-sm">Edit</a>
                        <form action="/courses/${Number(course.id)}" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }

        async function searchCourses(search) {
            if (courseController) {
                courseController.abort();
            }

            courseController = new AbortController();
            courseSearchError.hidden = true;
            courseSearchError.textContent = '';

            try {
                const params = new URLSearchParams({ search });
                const response = await fetch(`/courses/search?${params.toString()}`, {
                    signal: courseController.signal,
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const courses = await response.json();

                if (courses.length === 0) {
                    courseResults.innerHTML = `
                        <tr>
                            <td colspan="${emptyColspan}">No courses found.</td>
                        </tr>
                    `;
                    return;
                }

                courseResults.innerHTML = courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                courseSearchError.textContent = 'Unable to load courses. Please try again.';
                courseSearchError.hidden = false;
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            const term = this.value;

            searchTimeout = setTimeout(() => {
                searchCourses(term);
            }, 300);
        });
    </script>
</x-layouts.app>