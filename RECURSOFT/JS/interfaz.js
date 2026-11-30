/**
 * RecurSoft - Interacciones visuales de interfaz
 * (menús, contraseña, offcanvas, formularios visuales)
 */
(function () {
    "use strict";

    window.rsToast = function (mensaje, tipo) {
        var tipoValido = ["success", "error", "warning", "info"].indexOf(tipo) >= 0
            ? tipo
            : "success";
        var contenedor = document.querySelector(".rs-toast-contenedor");

        if (!contenedor) {
            contenedor = document.createElement("div");
            contenedor.className = "rs-toast-contenedor";
            contenedor.setAttribute("aria-live", "polite");
            contenedor.setAttribute("aria-atomic", "true");
            document.body.appendChild(contenedor);
        }

        var toast = document.createElement("div");
        toast.className = "rs-toast " + (tipoValido === "success" ? "" : tipoValido);
        toast.setAttribute("role", tipoValido === "error" ? "alert" : "status");

        var icono = document.createElement("i");
        icono.className = "bi rs-toast-icono " + {
            success: "bi-check-circle-fill",
            error: "bi-exclamation-circle-fill",
            warning: "bi-exclamation-triangle-fill",
            info: "bi-info-circle-fill"
        }[tipoValido];

        var contenido = document.createElement("div");
        contenido.className = "rs-toast-contenido";

        var titulo = document.createElement("strong");
        titulo.textContent = {
            success: "Operación exitosa",
            error: "No se pudo completar",
            warning: "Revisa la información",
            info: "Información"
        }[tipoValido];

        var texto = document.createElement("span");
        texto.textContent = String(mensaje || "");

        var cerrar = document.createElement("button");
        cerrar.type = "button";
        cerrar.className = "rs-toast-cerrar";
        cerrar.textContent = "×";
        cerrar.setAttribute("aria-label", "Cerrar notificación");

        contenido.append(titulo, texto);
        toast.append(icono, contenido, cerrar);
        contenedor.appendChild(toast);

        window.requestAnimationFrame(function () {
            toast.classList.add("visible");
        });

        var temporizador;

        function quitar() {
            window.clearTimeout(temporizador);
            toast.classList.remove("visible");
            window.setTimeout(function () {
                toast.remove();
            }, 300);
        }

        cerrar.addEventListener("click", quitar);
        temporizador = window.setTimeout(quitar, 4500);
    };

    window.rsConfirm = function (mensaje, opciones) {
        var opcionesDialogo = opciones || {};

        return new Promise(function (resolve) {
            var focoAnterior = document.activeElement;
            var fondo = document.createElement("div");
            fondo.className = "rs-confirmacion-fondo";

            var ventana = document.createElement("div");
            ventana.className = "rs-confirmacion";
            ventana.setAttribute("role", "alertdialog");
            ventana.setAttribute("aria-modal", "true");
            ventana.setAttribute("tabindex", "-1");

            var icono = document.createElement("div");
            icono.className = "rs-confirmacion-icono";
            if (opcionesDialogo.variant === "danger") {
                icono.classList.add("danger");
            }

            var iconoBootstrap = document.createElement("i");
            iconoBootstrap.className = opcionesDialogo.variant === "danger"
                ? "bi bi-exclamation-triangle"
                : "bi bi-question-circle";
            icono.appendChild(iconoBootstrap);

            var titulo = document.createElement("h5");
            titulo.textContent = opcionesDialogo.title || "Confirmar acción";

            var descripcion = document.createElement("p");
            descripcion.textContent = String(mensaje || "");

            var botones = document.createElement("div");
            botones.className = "rs-confirmacion-botones";

            var cancelar = document.createElement("button");
            cancelar.type = "button";
            cancelar.className = "btn btn-light";
            cancelar.textContent = opcionesDialogo.cancelText || "Cancelar";

            var confirmar = document.createElement("button");
            confirmar.type = "button";
            confirmar.className = opcionesDialogo.variant === "danger"
                ? "btn btn-danger"
                : "btn btn-primary";
            confirmar.textContent = opcionesDialogo.confirmText || "Confirmar";

            botones.append(cancelar, confirmar);
            ventana.append(icono, titulo, descripcion, botones);
            fondo.appendChild(ventana);
            document.body.appendChild(fondo);

            var resuelto = false;

            function cerrarDialogo(aceptado) {
                if (resuelto) {
                    return;
                }

                resuelto = true;
                fondo.classList.remove("visible");
                window.setTimeout(function () {
                    fondo.remove();
                    if (focoAnterior && typeof focoAnterior.focus === "function") {
                        focoAnterior.focus();
                    }
                }, 250);
                resolve(aceptado);
            }

            cancelar.addEventListener("click", function () {
                cerrarDialogo(false);
            });
            confirmar.addEventListener("click", function () {
                cerrarDialogo(true);
            });
            fondo.addEventListener("click", function (evento) {
                if (evento.target === fondo) {
                    cerrarDialogo(false);
                }
            });
            fondo.addEventListener("keydown", function (evento) {
                if (evento.key === "Escape") {
                    cerrarDialogo(false);
                }
            });

            window.requestAnimationFrame(function () {
                fondo.classList.add("visible");
                cancelar.focus();
            });
        });
    };

    document.addEventListener("DOMContentLoaded", function () {
        initPasswordToggle();
        initVisualForms();
        initMobileNavClose();
        initCollapsedSidebar();
        initFlashToasts();
        initFormConfirmations();
    });

    function initPasswordToggle() {
        var button = document.getElementById("togglePassword");
        var input = document.getElementById("password");
        if (!button || !input) {
            return;
        }

        button.addEventListener("click", function () {
            var hidden = input.getAttribute("type") === "password";
            input.setAttribute("type", hidden ? "text" : "password");
            var icon = button.querySelector("i");
            if (icon) {
                icon.className = hidden ? "bi bi-eye-slash" : "bi bi-eye";
            }
            button.setAttribute(
                "aria-label",
                hidden ? "Ocultar contraseña" : "Mostrar contraseña"
            );
        });
    }

   function initVisualForms() {
       document.querySelectorAll(".form-visual").forEach(function (form) {
           form.addEventListener("submit", function () {
               // Permite que el formulario se envíe normalmente al controlador.
           });
        });
   }

   function initFlashToasts() {
       document.querySelectorAll(".main-content .alert:not(.alert-light)").forEach(function (alerta) {
           var esEstado =
               alerta.classList.contains("alert-info") ||
               alerta.classList.contains("alert-success") ||
               alerta.classList.contains("alert-danger") ||
               alerta.classList.contains("alert-warning") ||
               alerta.classList.contains("alert-rs");

           if (!esEstado || alerta.closest(".modal")) {
               return;
           }

           var copia = alerta.cloneNode(true);
           copia.querySelectorAll(".btn-close").forEach(function (boton) {
               boton.remove();
           });

           var tipo = alerta.classList.contains("alert-danger") ||
               alerta.classList.contains("alert-rs-error")
               ? "error"
               : alerta.classList.contains("alert-warning")
                   ? "warning"
                   : alerta.classList.contains("alert-info")
                       ? "info"
                       : "success";

           window.rsToast(copia.textContent.trim(), tipo);
           alerta.remove();
       });
   }

   function initFormConfirmations() {
       document.addEventListener("submit", function (evento) {
           var formulario = evento.target;

           if (
               !(formulario instanceof HTMLFormElement) ||
               !formulario.hasAttribute("data-rs-confirm")
           ) {
               return;
           }

           if (formulario.dataset.rsConfirmConfirmed === "true") {
               delete formulario.dataset.rsConfirmConfirmed;
               return;
           }

           evento.preventDefault();
           evento.stopImmediatePropagation();

           var submitter = evento.submitter;
           var mensaje = formulario.dataset.confirmMessage ||
               "¿Deseas continuar con esta operación?";

           window.rsConfirm(mensaje, {
               title: "Confirmar eliminación",
               confirmText: "Eliminar",
               variant: "danger"
           }).then(function (confirmado) {
               if (!confirmado) {
                   return;
               }

               formulario.dataset.rsConfirmConfirmed = "true";

               if (typeof formulario.requestSubmit === "function") {
                   if (submitter && submitter.form === formulario) {
                       formulario.requestSubmit(submitter);
                   } else {
                       formulario.requestSubmit();
                   }
               } else {
                   formulario.submit();
               }
           });
       }, true);
   }

    function initMobileNavClose() {
        var sidebar = document.getElementById("sidebarRecursoft");
        if (!sidebar || typeof bootstrap === "undefined") {
            return;
        }

        sidebar.querySelectorAll(".nav-link").forEach(function (link) {
            link.addEventListener("click", function () {
                if (window.innerWidth < 992) {
                    var instance = bootstrap.Offcanvas.getInstance(sidebar);
                    if (instance) {
                        instance.hide();
                    }
                }
            });
        });
    }

    function initCollapsedSidebar() {
        var toggle = document.getElementById("btnCollapseSidebar");
        if (!toggle) {
            return;
        }

        var stored = window.localStorage.getItem("rs-sidebar-collapsed");
        if (stored === "1" && window.innerWidth >= 992) {
            document.body.classList.add("sidebar-collapsed");
        }

        toggle.addEventListener("click", function () {
            if (window.innerWidth < 992) {
                return;
            }
            document.body.classList.toggle("sidebar-collapsed");
            window.localStorage.setItem(
                "rs-sidebar-collapsed",
                document.body.classList.contains("sidebar-collapsed") ? "1" : "0"
            );
        });
    }
})();
