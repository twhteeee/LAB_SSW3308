<div class="modal fade" id="deleteModal{{ $event->id }}" tabindex="-1"
     aria-labelledby="deleteLabel{{ $event->id }}" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="deleteLabel{{ $event->id }}">Delete this event?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>You are about to delete <strong>{{ $event->title }}</strong>.</p>
                <p class="text-danger mb-0">
                    This also deletes its {{ $event->seats_taken }} registration(s) and cannot be undone.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="{{ route('organizer.events.destroy', $event) }}" method="post">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Yes, delete</button>
                </form>
            </div>
        </div>
    </div>
</div>