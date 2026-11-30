

document.addEventListener("DOMContentLoaded", () => {

    // 1. ESTILOS DE ANIMACIÓN
 

    const estilos = document.createElement("style");

    estilos.textContent = `
        html {
            scroll-behavior: smooth;
        }

        .rs-animar {
            opacity: 0;
            transform: translateY(35px);
            transition: opacity .8s ease, transform .8s ease;
        }

        .rs-animar.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Animación del título principal */
        .hero-title {
            animation: aparecerArriba 1s ease;
        }

        /* Animación del panel principal */
        .preview-panel {
            animation: aparecerPanel 1.2s ease;
            transition: transform .4s ease, box-shadow .4s ease;
        }

        .preview-panel:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,.15);
        }

        /* Efectos de las tarjetas */
        .feature-card,
        .value-card,
        .info-card,
        .preview-tile,
        .benefit-item,
        .contact-card {
            transition: transform .35s ease, box-shadow .35s ease;
        }

        .feature-card:hover,
        .value-card:hover,
        .info-card:hover,
        .preview-tile:hover,
        .benefit-item:hover,
        .contact-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,.10);
        }

        /* Animación de iconos */
        .feature-card i,
        .value-card i,
        .preview-tile i,
        .benefit-item i {
            transition: transform .4s ease;
        }

        .feature-card:hover i,
        .value-card:hover i,
        .preview-tile:hover i,
        .benefit-item:hover i {
            transform: scale(1.15) rotate(-8deg);
        }

        /* Botones */
        .btn-brand,
        .btn-outline-brand {
            transition: transform .3s ease, box-shadow .3s ease;
        }

        .btn-brand:hover,
        .btn-outline-brand:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(37,99,235,.20);
        }

        /* Botón volver arriba */
        .btn-volver-arriba {
            opacity: 0;
            visibility: hidden;
            transform: translateY(15px);
            transition: all .3s ease;
        }

        .btn-volver-arriba.rs-activo {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        /* Animaciones principales */
        @keyframes aparecerArriba {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes aparecerPanel {
            from {
                opacity: 0;
                transform: translateX(40px) scale(.95);
            }
            to {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }

        /* Accesibilidad */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
                scroll-behavior: auto !important;
            }

            .rs-animar {
                opacity: 1;
                transform: none;
            }
        }
    `;

    document.head.appendChild(estilos);


    // 2. ANIMACIONES AL DESPLAZARSE
  

    const elementos = document.querySelectorAll(`
        .section-heading,
        .about-illustration,
        .info-card,
        .value-card,
        .feature-card,
        .benefit-item,
        .contact-card,
        .mini-feature
    `);

    elementos.forEach(elemento => {
        elemento.classList.add("rs-animar");
    });

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        elementos.forEach(elemento => elemento.classList.add("visible"));
    } else if ("IntersectionObserver" in window) {

        const observador = new IntersectionObserver((entradas, observer) => {

            entradas.forEach(entrada => {

                if (entrada.isIntersecting) {

                    entrada.target.classList.add("visible");

                    observer.unobserve(entrada.target);
                }

            });

        }, {
            threshold: 0.15
        });

        elementos.forEach(elemento => {
            observador.observe(elemento);
        });

    } else {
        elementos.forEach(elemento => elemento.classList.add("visible"));
    }


   
    // 3. ANIMACIÓN ESCALONADA DE TARJETAS
   

    document.querySelectorAll(".row").forEach(fila => {

        const tarjetas = fila.querySelectorAll(`
            .feature-card,
            .value-card,
            .info-card,
            .benefit-item,
            .preview-tile
        `);

        tarjetas.forEach((tarjeta, indice) => {

            tarjeta.style.transitionDelay = `${indice * 100}ms`;

        });

    });


    // 4. BOTÓN VOLVER ARRIBA
   

    const botonArriba = document.querySelector(".btn-volver-arriba");

    if (botonArriba) {

        window.addEventListener("scroll", () => {

            if (window.scrollY > 350) {

                botonArriba.classList.add("rs-activo");

            } else {

                botonArriba.classList.remove("rs-activo");

            }

        }, { passive: true });

        botonArriba.addEventListener("click", (evento) => {

            evento.preventDefault();

            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });

        });

    }


    // 5. DESPLAZAMIENTO SUAVE ENTRE SECCIONES
  

    document.querySelectorAll('a[href^="#"]').forEach(enlace => {

        enlace.addEventListener("click", evento => {

            const destino = enlace.getAttribute("href");

            if (!destino || destino === "#") return;

            const seccion = document.querySelector(destino);

            if (seccion) {

                evento.preventDefault();

                seccion.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });

            }

        });

    });

});


// 6. ANIMACIONES DEL INICIO DE SESIÓN


document.addEventListener("DOMContentLoaded", () => {

    if (!document.body.classList.contains("login-page")) {
        return;
    }

    const estilosLogin = document.createElement("style");

    estilosLogin.textContent = `

        /* Panel izquierdo */
        .login-brand-panel {
            animation: loginEntradaIzquierda .9s ease both;
        }

        /* Tarjeta de inicio de sesión */
        .login-card {
            opacity: 0;
            animation: loginEntradaTarjeta 1s ease .2s forwards;
            transition: transform .35s ease, box-shadow .35s ease;
        }

        .login-card:hover {
            transform: translateY(-4px);
        }

        /* Logotipos */
        .login-brand-panel img,
        .login-card img {
            animation: loginLogo 1s ease;
            transition: transform .3s ease;
        }

        .login-brand-panel img:hover,
        .login-card img:hover {
            transform: scale(1.08) rotate(-3deg);
        }

        /* Campos del formulario */
        .login-card .form-control {
            transition: border-color .3s ease, box-shadow .3s ease;
        }

        .login-card .form-control:focus {
            transform: scale(1.01);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, .12);
        }

        /* Botón de inicio */
        .login-card .btn-rs {
            transition: transform .3s ease, box-shadow .3s ease;
        }

        .login-card .btn-rs:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, .25);
        }

        .login-card .btn-rs:active {
            transform: scale(.97);
        }

        /* Mensajes de error */
        .login-card .alert {
            animation: loginError .5s ease both;
        }

        @keyframes loginEntradaIzquierda {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes loginEntradaTarjeta {
            from {
                opacity: 0;
                transform: translateY(35px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes loginLogo {
            from {
                opacity: 0;
                transform: scale(.7);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes loginError {
            from {
                opacity: 0;
                transform: translateY(-12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .login-brand-panel,
            .login-card,
            .login-brand-panel img,
            .login-card img,
            .login-card .alert {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
        }
    `;

    document.head.appendChild(estilosLogin);

});



document.addEventListener('DOMContentLoaded', () => {

    // Evitar animaciones si el usuario las tiene desactivadas
    const movimientoReducido = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (movimientoReducido) return;

    // ESTILOS GENERALES
    const estilos = document.createElement('style');

    estilos.textContent = `
        .page-heading,
        .resumen-recursos,
        .resumen-card,
        .filtros-recursos,
        .filtros-usuarios,
        .filtros-empleados,
        .tabla-recursos,
        .tabla-usuarios-contenedor,
        .tabla-empleados-contenedor,
        .tabla-beneficiarios-contenedor,
        .tabla-recursos,
        .usuario-card,
        .empleado-card,
        .beneficiario-card,
        .card-rs,
        .admin-hero {
            animation: rsEntrada .7s ease both;
        }

        /* TARJETAS */
        .resumen-card,
        .stat-card,
        .usuario-card,
        .empleado-card,
        .beneficiario-card,
        .quick-access {
            transition: transform .3s ease, box-shadow .3s ease;
        }

        .resumen-card:hover,
        .stat-card:hover,
        .usuario-card:hover,
        .empleado-card:hover,
        .beneficiario-card:hover,
        .quick-access:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px rgba(0,0,0,.10);
        }

        /* ICONOS */
        .resumen-icono,
        .stat-icon,
        .usuario-card-icono,
        .quick-access i {
            transition: transform .35s ease;
        }

        .resumen-card:hover .resumen-icono,
        .stat-card:hover .stat-icon,
        .usuario-card:hover .usuario-card-icono,
        .quick-access:hover i {
            transform: scale(1.12) rotate(-6deg);
        }

        /* FILAS DE TABLAS */
        .table tbody tr {
            animation: rsFilaEntrada .45s ease both;
            transition: background-color .25s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(37,99,235,.045);
        }

        /* BOTONES */
        button,
        .btn,
        .btn-accion,
        .btn-recurso-editar,
        .btn-recurso-eliminar {
            transition: transform .2s ease, box-shadow .2s ease;
        }

        button:hover:not(:disabled),
        .btn:hover,
        .btn-accion:hover,
        .btn-recurso-editar:hover,
        .btn-recurso-eliminar:hover {
            transform: translateY(-2px);
        }

        /* CAMPOS */
        .form-control,
        .form-select,
        textarea {
            transition: border-color .2s ease, box-shadow .2s ease,
                        transform .2s ease;
        }

        .form-control:focus,
        .form-select:focus,
        textarea:focus {
            transform: translateY(-1px);
        }

        /* MODALES */
        .modal.show .modal-dialog {
            animation: rsModalEntrada .3s ease both;
        }

        /* ALERTAS Y TOAST */
        .alert,
        .toast {
            animation: rsEntrada .4s ease both;
        }

        /* ANIMACIONES */
        @keyframes rsEntrada {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes rsFilaEntrada {
            from {
                opacity: 0;
                transform: translateX(-12px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes rsModalEntrada {
            from {
                opacity: 0;
                transform: translateY(20px) scale(.97);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* RESPETAR PREFERENCIAS DEL USUARIO */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }
    `;

    document.head.appendChild(estilos);

    // ANIMACIÓN DE ENTRADA DE SECCIONES
    const secciones = document.querySelectorAll(
        '.page-heading, .resumen-recursos, .filtros-recursos, ' +
        '.filtros-usuarios, .filtros-empleados, .tabla-recursos, ' +
        '.tabla-usuarios-contenedor, .tabla-empleados-contenedor, ' +
        '.tabla-beneficiarios-contenedor, .admin-hero, .card-rs'
    );

    secciones.forEach((elemento, index) => {
        elemento.style.animationDelay = `${index * 0.10}s`;
    });

    // CONTADORES ANIMADOS
    const contadores = document.querySelectorAll('.stat-value');

    function animarContador(elemento) {
        if (elemento.dataset.animado === 'true') return;

        elemento.dataset.animado = 'true';

        const valorFinal = parseInt(
            elemento.textContent.replace(/[^\d]/g, ''),
            10
        );

        if (isNaN(valorFinal)) return;

        const duracion = 1200;
        const inicio = performance.now();

        function actualizar(tiempo) {
            const progreso = Math.min(
                (tiempo - inicio) / duracion,
                1
            );

            const valor = Math.floor(
                valorFinal * (1 - Math.pow(1 - progreso, 3))
            );

            elemento.textContent = valor.toLocaleString('es-CO');

            if (progreso < 1) {
                requestAnimationFrame(actualizar);
            }
        }

        requestAnimationFrame(actualizar);
    }

    if ('IntersectionObserver' in window) {
        const observador = new IntersectionObserver((entradas, observer) => {
            entradas.forEach(entrada => {
                if (entrada.isIntersecting) {
                    animarContador(entrada.target);
                    observer.unobserve(entrada.target);
                }
            });
        }, { threshold: .5 });

        contadores.forEach(contador => observador.observe(contador));
    } else {
        contadores.forEach(animarContador);
    }

});

