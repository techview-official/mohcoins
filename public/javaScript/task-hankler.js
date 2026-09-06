let taskInterval;

function startSecureTask(taskId, link, remainingSeconds){
    const btn = document.getElementById(`task-btn-${taskId}`);
    fetch('/tasks/start', {
        method: 'POST', 
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ task_id: taskId })
    })
    .then(response => response.json())
    .then(data => {
        if(data.status === 'started'){
            window.open(link, '_blank');

            let timer = remainingSeconds;
            btn.disabled = true;

            taskInterval = setInterval(() => {
                if(document.hidden){
                    btn.innerText = "صفحه را نبندید";
                    return;
                }
                timer--;
                btn.innerText = `${timer}s صبر کنید`;

                if(timer <= 0){
                    clearInterval(taskInterval);
                    btn.disabled = false;
                    btn.innerText = "تایید نهایی و دریافت پاداش";
                    btn.style.backgroundColor = "#ffcc00";
                    btn.style.color = "#000";
                    btn.onclick = () => verifyTask(taskId);
                }
            }, 1000);
        }
    });
}
function verifyTask(taskId){
    const btn = document.getElementById(`task-btn-${taskId}`);
    btn.innerText = "درحال بررسی...";
    btn.disabled = true;

    fetch('/tasks/verify', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ task_id: taskId})
    })
    .then(response => response.json())
    .then(data => {
        if(data.success){
            btn.innerText = "موفقیت آمیز";
            btn.style.backgroundColor = "#22c55e";
            setTimeout(() => location.reload(), 1500);
        }else{
            alert(data.error || "خطایی رخ داد");
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        btn.disabled = false;
        btn.innerText = "تلاش مجدد";
    });
}