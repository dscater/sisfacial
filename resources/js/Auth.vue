<template>
    <div class="login-page">
        <div class="login-box">
            <!-- /.login-logo -->
            <div class="card border border-primary">
                <div class="card-header text-center">
                    <div class="row">
                        <div class="col-12">
                            <img
                                :src="logo"
                                alt="Logo"
                                height="110px"
                                class="rounded"
                            />
                        </div>
                    </div>
                    <router-link :to="{ name: 'login' }" class="h5 text-white"
                        ><b v-text="empresa"></b
                    ></router-link>
                </div>
                <div class="card-body pt-1">
                    <div class="row">
                        <div class="col-12 text-center text-white text-md">
                            Inicio de sessión
                        </div>
                    </div>
                    <div v-show="facial" class="row">
                        <div class="col-6">
                            <span class="text-white"
                                >Espera: {{ tiempoActual }} segundo(s)</span
                            >
                        </div>
                        <div class="col-6">
                            <span class="text-white"
                                >Intentos: {{ intentosActual }}</span
                            >
                        </div>
                        <div
                            class="col-6 mt-2"
                            :class="{
                                'text-gray': !existeFacial,
                                'text-success': existeFacial,
                            }"
                        >
                            RECONOCIMIENTO FACIAL
                        </div>
                        <div
                            class="col-6 mt-2"
                            :class="{
                                'text-gray': !existeDedos,
                                'text-success': existeDedos,
                            }"
                        >
                            NÚMERO DE DEDOS
                        </div>
                        <div class="col-12 text-white mt-2" v-if="existeFacial">
                            Levanta una mano con {{ dedos_detectar }} dedos
                        </div>
                        <div class="col-12">
                            <div class="input-group my-2">
                                <input
                                    type="text"
                                    class="form-control"
                                    placeholder="Ingresa tu Usuario"
                                    v-model="usuario"
                                    autofocus
                                    @keyup="detectaUsuario"
                                />
                                <div class="input-group-append">
                                    <div class="input-group-text bg-primary">
                                        <span class="fas fa-user"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12" v-show="!muestraVideo && !usuario">
                            <div class="alert alert-info">
                                Ingresa tu usuario para empezar
                            </div>
                        </div>
                        <div class="col-12">
                            <video
                                id="video"
                                autoplay
                                playsinline
                                width="100%"
                            ></video>
                            <canvas
                                id="canvas"
                                width="320"
                                height="240"
                                style="display: none"
                            ></canvas>
                            <!-- <img
                                id="processed"
                                style="width: 100%"
                                height="240"
                            /> -->
                        </div>
                        <div class="col-12" v-if="!existeFacial">
                            <div
                                class="alert text-center"
                                :class="{
                                    'bg-success': existeFacial,
                                    'bg-danger': !existeFacial,
                                }"
                            >
                                {{ messageFacial }}
                            </div>
                        </div>
                        <div class="col-12" v-if="existeFacial">
                            <div
                                class="alert text-center"
                                :class="{
                                    'bg-success': existeDedos,
                                    'bg-danger': !existeDedos,
                                }"
                            >
                                {{ messageDedos }}
                            </div>
                        </div>
                    </div>
                    <div v-show="!facial">
                        <div class="input-group mb-3">
                            <input
                                type="text"
                                class="form-control"
                                placeholder="Usuario"
                                v-model="usuario"
                                @keypress.enter="login()"
                                autofocus
                            />
                            <div class="input-group-append">
                                <div class="input-group-text bg-primary">
                                    <span class="fas fa-user"></span>
                                </div>
                            </div>
                        </div>
                        <div class="input-group mb-3">
                            <input
                                type="password"
                                class="form-control"
                                placeholder="Contraseña"
                                v-model="password"
                                @keypress.enter="login()"
                            />
                            <div class="input-group-append">
                                <div class="input-group-text bg-primary">
                                    <span class="fas fa-lock"></span>
                                </div>
                            </div>
                        </div>
                        <div class="row" v-if="error">
                            <div class="col-12">
                                <div class="callout callout-danger">
                                    <h5>¡Error!</h5>
                                    <p>
                                        El usuario o contraseña son incorrectos
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <!-- /.col -->
                            <div class="col-12">
                                <button
                                    type="button"
                                    class="btn btn-primary btn-block btn-flat font-weight-bold"
                                    @click.prevent="login()"
                                    v-loading.fullscreen.lock="
                                        fullscreenLoading
                                    "
                                >
                                    Acceder
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 text-center mt-2">
                        <el-switch
                            style="display: block"
                            v-model="facial"
                            active-color="#13ce66"
                            inactive-color="#ffc107"
                            active-text="Reconocimiento Facial"
                            inactive-text="Por Contraseña"
                            @change="cambioAcceso"
                        >
                        </el-switch>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        empresa: { String, default: "Nombre Empresa" },
        logo: {
            String,
            default:
                "https://www.logodesign.net/logo/eye-and-house-5806ld.png?size=2&industry=All",
        },
        configuracion: {
            String,
            default: "",
        },
    },
    data() {
        return {
            usuario: "",
            password: "",
            facial: true,
            error: false,
            // FACIAL
            intervalUsuario: null,
            muestraVideo: false,
            intervalEnvio: null,
            tipo: "RECONOCIMIENTO FACIAL",
            fullscreenLoading: false,
            isVideoActive: true,
            intervalResultado: null,
            errorFacial: false,
            existeFacial: false,
            messageFacial: "",
            errorDedos: false,
            existeDedos: false,
            messageDedos: "",
            dedos_detectar: 0,
            tiempoReconocimiento: 10,
            tiempoActual: 10,
            intentosReconocimiento: 5,
            intentosActual: 5,
        };
    },
    mounted() {
        this.iniciaVideo();
        this.tiempoActual = this.tiempoReconocimiento;
        this.intentosActual = this.intentosReconocimiento;
        if (this.muestraVideo) {
            this.iniciaEnvios();
        }
    },
    methods: {
        detectaUsuario() {
            const self = this;
            clearInterval(self.intervalUsuario);
            this.intervalUsuario = setTimeout(() => {
                if (this.usuario) {
                    this.iniciaEnvios();
                    this.muestraVideo = true;
                } else {
                    this.muestraVideo = false;
                    this.detieneEnvios();
                    clearInterval(self.intervalUsuario);
                }
            }, 300);
        },
        cambioAcceso() {
            if (!this.facial) {
                clearInterval(this.intervalEnvio);
            } else {
                if (this.usuario) {
                    this.reiniciaReconocimiento();
                    this.iniciaVideo();
                }
            }
        },
        reiniciaReconocimiento() {
            this.tiempoActual = this.tiempoReconocimiento;
            this.intentosActual = this.intentosReconocimiento;
            this.existeFacial = false;
            this.existeDedos = false;
            this.iniciaEnvios();
        },
        reiniciaConteos() {
            this.tiempoActual = this.tiempoReconocimiento;
            this.intentosActual = this.intentosReconocimiento;
            this.iniciaEnvios();
        },
        // RECONOCIMIENTO FACIAL
        iniciaEnvios() {
            this.intervalEnvio = setInterval(async () => {
                await this.sendLoginFacial();
                this.tiempoActual--;
                if (this.tiempoActual == 0) {
                    this.intentosActual--;
                    this.tiempoActual = this.tiempoReconocimiento;
                }
                if (this.intentosActual <= 0) {
                    this.detieneEnvios();
                    if (!this.existeFacial || !this.existeDedos) {
                        this.errorFacial = true;
                        this.messageFacial =
                            "Todos los intentos usados. Recarga la página para intentar nuevamente";
                        if (this.existeFacial) {
                            this.errorDedos = true;
                            this.messageDedos =
                                "Todos los intentos usados. Recarga la página para intentar nuevamente";
                        }
                    }
                }
            }, 1000);
        },
        detieneEnvios() {
            clearInterval(this.intervalEnvio);
        },
        iniciaVideo() {
            navigator.mediaDevices
                .getUserMedia({ video: true })
                .then((stream) => {
                    const video = document.getElementById("video");
                    video.srcObject = stream;
                    video.play();
                });
        },
        async sendLoginFacial() {
            try {
                const video = document.getElementById("video");
                const canvas = document.getElementById("canvas");

                if (!video || !canvas) {
                    console.error("No se encontró video o canvas");
                    return;
                }

                const ctx = canvas.getContext("2d");

                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                const dataUrl = canvas.toDataURL("image/jpeg");

                const { data } = await axios.post("/login_facial", {
                    usuario: this.usuario,
                    frame: dataUrl,
                    accion: this.existeFacial ? "dedos" : "facial",
                });

                // document.getElementById(
                //     "processed"
                // ).src = `data:image/jpeg;base64,${data.frame}`;

                if (!this.existeFacial) {
                    this.errorFacial = data.error;
                    this.existeFacial = data.existe;
                    this.messageFacial = data.message;
                    if (this.existeFacial) {
                        this.detieneEnvios();
                        this.generaNumDedos();
                        this.reiniciaConteos();
                    }
                }

                if (this.existeFacial) {
                    if (!this.existeDedos) {
                        this.errorDedos = data.error;
                        if (data.dedos == this.dedos_detectar) {
                            this.existeDedos = data.dedos;
                            console.log("INICIA LOGIN");
                            // INICIAR LOGIN
                            this.detieneEnvios();
                            this.loginCorrecto();
                        } else {
                            this.messageDedos = data.dedos + " Detectados";
                        }
                    }
                }
                console.log(data);
            } catch (error) {
                console.error(error);

                if (error.response) {
                    console.log("Status:", error.response.status);
                    console.log("Data:", error.response.data);
                }
            }
        },

        generaNumDedos() {
            let anterior_dedos = this.dedos_detectar;
            do {
                // Generar un número aleatorio del 1 al 5
                this.dedos_detectar = Math.floor(Math.random() * 5) + 1;
            } while (anterior_dedos === this.dedos_detectar);
        },

        loginCorrecto() {
            this.fullscreenLoading = true;
            axios
                .post("/inicia_por_facial", {
                    usuario: this.usuario,
                })
                .then((res) => {
                    let user = res.data.user;
                    setTimeout(() => {
                        this.obtienePermisos(user);
                    }, 50);
                })
                .catch((error) => {
                    this.error = true;
                    this.password = "";
                    console.log(error);
                    this.fullscreenLoading = false;
                });
        },

        // LOGIN NORMAL
        login() {
            this.fullscreenLoading = true;
            axios
                .post("/login", {
                    usuario: this.usuario,
                    password: this.password,
                })
                .then((res) => {
                    let user = res.data.user;
                    setTimeout(() => {
                        this.obtienePermisos(user);
                    }, 50);
                })
                .catch((error) => {
                    this.error = true;
                    this.password = "";
                    console.log(error);
                    this.fullscreenLoading = false;
                });
        },
        obtienePermisos(user) {
            axios.get("/admin/usuarios/getPermisos/" + user.id).then((res) => {
                this.error = false;
                this.$router.push({ name: "inicio" });
                localStorage.setItem("configuracion", this.configuracion);
                localStorage.setItem("permisos", JSON.stringify(res.data));
                localStorage.setItem("user", JSON.stringify(user));
                location.reload();
            });
        },
    },
};
</script>

<style>
.login-page {
    background: #00000081;
}

.login-page .card {
    border-radius: 0px;
    box-shadow: 0px 0px 1px 1px var(--primary);
    background: var(--transparente);
}
.login-page .card-header {
    border-bottom: solid 1px var(--primary);
}
</style>
