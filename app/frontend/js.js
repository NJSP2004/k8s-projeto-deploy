$("#button-blue").on("click", function() {

    var button = $(this);

    var txt_nome = $("#name").val().trim();
    var txt_email = $("#email").val().trim();
    var txt_comentario = $("#comment").val().trim();

    if (!txt_nome || !txt_email || !txt_comentario) {
        alert("Preencha todos os campos.");
        return;
    }

    $.ajax({
        url: "/api/index.php",
        type: "POST",
        dataType: "json",
        data: {
            nome: txt_nome,
            email: txt_email,
            comentario: txt_comentario
        },
        beforeSend: function() {
            button.prop("disabled", true);
            console.log("Enviando dados...");
        }
    })
    .done(function(response) {
        alert(response.message);

        if (response.success) {
            $("#contact")[0].reset();
        }
    })
    .fail(function(xhr) {
        var message = "Não foi possível enviar a mensagem.";

        if (xhr.responseJSON && xhr.responseJSON.message) {
            message = xhr.responseJSON.message;
        }

        alert(message);
        console.error("Erro na requisição:", xhr.status, message);
    })
    .always(function() {
        button.prop("disabled", false);
    });

});