<style>
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        justify-content: center;
        align-items: center;
        z-index: 10000;
    }

    .modal-content {
        background-color: white;
        padding: 0;
        border-radius: 10px;
        position: relative;
        width: {{ env('WIDTH_ANHQUANGCAO') }};
        height: {{ env('HEIGHT_ANHQUANGCAO') }};
        max-width: 95vw;
        max-height: 95vh;
        text-align: center;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .close-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        border: none;
        font-size: 30px;
        cursor: pointer;
        color: white;
        padding-bottom: 5px;
        padding-left: 13px;
        padding-right: 13px;
        /* padding: 0px 10px; */
        background-color: #00319a;
        border-radius: 50%;
        z-index: 10;
    }

    .modal img {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
        object-fit: contain;
        border-radius: 10px;
        display: block;
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('adModal');
        modal.style.display = 'flex';
    });

    function closeModal() {
        document.getElementById('adModal').style.display = 'none';
    }
</script>


<div id="adModal" class="modal">
    <div class="modal-content">
        <button class="close-btn" onclick="closeModal()">&times;</button>
        <img src="{{ env('ANHQUANGCAO') }}" alt="Ad Image">
    </div>
</div>
