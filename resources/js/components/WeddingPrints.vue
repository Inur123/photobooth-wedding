<script setup lang="ts">
defineProps<{ priority?: boolean }>();
</script>

<template>
    <figure
        class="prints"
        aria-label="Contoh foto pengantin dan photostrip tamu"
    >
        <div class="portrait">
            <img
                src="/images/stitch/img-06.jpg"
                alt="Pengantin tertawa sambil berpose di depan kamera"
                width="512"
                height="279"
                :fetchpriority="priority ? 'high' : 'auto'"
            />
            <div class="signature">
                Dita &amp; Dimas
                <svg viewBox="0 0 66 55" aria-hidden="true">
                    <path
                        d="M29 50C18 42 -6 21 6 10C14 1 28 14 31 25C35 10 54 -3 60 7C67 20 42 42 30 51C21 43 7 29 6 20"
                    />
                </svg>
            </div>
        </div>
        <div class="strip">
            <img
                src="/images/stitch/img-11.jpg"
                alt="Tiga sahabat berfoto di meja resepsi"
                width="512"
                height="279"
            />
            <img
                src="/images/stitch/img-10.jpg"
                alt="Para tamu tertawa bersama"
                width="512"
                height="279"
            />
            <img
                src="/images/stitch/img-12.jpg"
                alt="Foto bersama teman pengantin"
                width="512"
                height="279"
            />
            <span>12 · 12 · 26</span>
        </div>
        <svg class="flash" viewBox="0 0 80 76" aria-hidden="true">
            <path d="M46 48Q28 36 7 30M54 33Q47 13 44 8M37 64Q20 63 12 67" />
        </svg>
        <figcaption class="annotation">
            Dari kamera tamu
            <svg aria-hidden="true" viewBox="0 0 112 58">
                <path d="M4 43Q74 70 103 7M78 15L104 6L106 32" />
            </svg>
        </figcaption>
    </figure>
</template>

<style scoped>
.prints {
    position: relative;
    width: 100%;
    aspect-ratio: 1.1;
    container-type: inline-size;
    font-family: var(--font-hand);
    font-weight: 600;
}
.portrait,
.strip {
    position: absolute;
    padding: 2.5%;
    background: #fffefa;
    box-shadow:
        0 1px 2px #38251224,
        0 6px 12px #52321e14,
        0 22px 38px -10px #52321e32;
}
.portrait {
    width: 65%;
    left: 6%;
    top: 11%;
    padding-bottom: 0;
    transform: rotate(-7deg);
}
.portrait::before {
    content: '';
    position: absolute;
    height: 9%;
    width: 39%;
    top: -4%;
    left: 28%;
    transform: rotate(-6deg);
    background: #ddc9a6c9;
    clip-path: polygon(
        0 0,
        100% 0,
        98% 18%,
        100% 34%,
        98% 62%,
        99% 77%,
        97% 100%,
        1% 100%,
        2% 86%,
        0 69%,
        2% 50%,
        0 33%,
        2% 13%
    );
}
.portrait img {
    width: 100%;
    height: auto;
    aspect-ratio: 1.04;
    object-fit: cover;
    object-position: 51% center;
}
.signature {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4%;
    padding-right: 21%;
    font-size: 6.1cqi;
    line-height: 1.95;
}
.prints svg {
    fill: none;
    stroke: var(--color-stamp);
    stroke-linejoin: round;
    stroke-linecap: round;
}
.signature svg {
    width: 12%;
    stroke-width: 4.5;
    transform: rotate(10deg);
}
.strip {
    top: 8%;
    right: 6%;
    width: 32%;
    padding: 1.8% 1.8% 0;
    transform: rotate(9deg);
    text-align: center;
}
.strip img {
    width: 100%;
    height: auto;
    aspect-ratio: 1.34;
    object-fit: cover;
}
.strip img + img {
    margin-top: 5%;
}
.strip span {
    display: block;
    font-size: 3.7cqi;
    line-height: 1.9;
}
.flash {
    position: absolute;
    width: 13%;
    left: -4%;
    top: 2%;
    stroke-width: 5;
}
.annotation {
    position: absolute;
    display: flex;
    align-items: center;
    gap: 4%;
    bottom: -3%;
    left: 29%;
    width: 58%;
    color: var(--color-stamp);
    font-size: 5.2cqi;
    line-height: 1.2;
    transform: rotate(-5deg);
}
.annotation svg {
    width: 29%;
    stroke-width: 3.5;
    transform: translateY(9%);
}
</style>
