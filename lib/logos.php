<?php
// Which picture belongs to a name. The first rule that matches wins, so special names come before general ones.
// The rules are those of the app: https://github.com/qcom-toolbox/Specs/blob/master/src/Logos.java

const LOGO_RULES = [
    'cpu' => [
        'virtual cpu|qemu|kvm64|tcg' => 'QEMU',
        'intel.*' => 'Intel CPU',
        'ryzen threadripper|threadripper' => 'AMD Threadripper',
        'epyc' => 'AMD EPYC',
        'ryzen' => 'AMD Ryzen',
        'amd|authenticamd|athlon|opteron|phenom|sempron|hygon' => 'AMD',
        'apple' => 'Apple CPU',
        'rockchip|rk\d+\w*' => 'Rockchip',
        'raspberry pi' => 'Raspberry Pi',
        'broadcom|bcm\d+\w*' => 'Broadcom',
        'allwinner|sun\d+i\w*' => 'Allwinner',
        'amlogic|meson\w*' => 'Amlogic',
        'mediatek|helio|dimensity|mt\d{4}\w*' => 'Mediatek',
        'snapdragon' => 'Snapdragon',
        'qualcomm|qcom' => 'Qualcomm',
        'samsung|exynos\w*' => 'Exynos',
        'hisilicon|huawei|kirin|kunpeng' => 'Huawei',
        'ampere|altra' => 'Ampere',
        'nvidia|tegra\w*|grace' => 'Nvidia',
        'unisoc|spreadtrum|sprd|ums\d+\w*' => 'Unisoc',
        'google' => 'Google',
        'nxp|freescale|imx\d+\w*' => 'NXP',
        'stmicroelectronics|stm32\w*' => 'STMicroelectronics',
        'renesas' => 'Renesas',
        'xilinx|zynq\w*' => 'Xilinx',
        'microchip|atmel' => 'Microchip',
        'socionext' => 'Socionext',
        'marvell|cavium|thunderx\w*' => 'Marvell',
        'fujitsu|a64fx' => 'Fujitsu',
        'starfive' => 'StarFive',
        'sophgo' => 'Sophgo',
        'spacemit' => 'SpacemiT',
        't-head' => 'T-Head',
        'loongson\w*' => 'Loongson',
        'sifive' => 'SiFive',
        'risc-?v|rv(32|64)\w*' => 'RISC-V',
        'ibm|power\d+|powerpc' => 'IBM',
        'cyrix\w*' => 'Cyrix',
        'transmeta|genuinetmx86' => 'Transmeta',
        'arm\w*|cortex.*|neoverse.*' => 'ARM',
    ],
    'gpu' => [
        'virtualbox' => 'VirtualBox',
        'parallels' => 'Parallels',
        'vmware' => 'VM Ware',
        'qxl|virtio|qemu|bochs|cirrus logic' => 'QEMU',
        'microsoft (basic|hyper-v|remote).*|hyper-v.*' => 'Microsoft Windows',
        'arc' => 'Intel ARC',
        'intel' => 'Intel GPU',
        'nvidia|geforce|quadro|tesla' => 'Nvidia',
        'amd|radeon' => 'AMD Radeon',
        'ati' => 'ATI Graphics',
        'apple' => 'Apple GPU',
        'adreno' => 'Adreno',
        'helio' => 'Helio',
        'videocore|broadcom|v3d|vc4' => 'Broadcom',
        'powervr|imagination' => 'PowerVR',
        'xclipse|samsung' => 'Exynos',
        'moore threads|mtt' => 'Moore Threads',
        'matrox' => 'Matrox',
        '3dfx|voodoo\w*' => '3dfx',
        's3|chrome \d+' => 'S3 Graphics',
        'sis|silicon integrated systems' => 'SiS',
        'loongson' => 'Loongson',
        'huawei|hisilicon|hibmc' => 'Huawei',
        'rockchip' => 'Rockchip',
        'mali|immortalis|panfrost|panthor' => 'Mali',
        'arm' => 'ARM',
        'qualcomm' => 'Qualcomm',
        'virtual.*|vm' => 'Virtual Machine',
        'u?hd graphics.*' => 'Intel GPU',
    ],
    'linux' => [
        'kubuntu' => 'Kubuntu Linux',
        'lubuntu' => 'Lubuntu Linux',
        'xubuntu' => 'Xubuntu Linux',
        'ubuntu' => 'Ubuntu Linux',
        'endeavour\s?os' => 'Endeavour OS Linux',
        'garuda' => 'Garuda Linux',
        'cachy\s?os' => 'Cachy OS Linux',
        'artix' => 'Artix Linux',
        'asahi|fedora linux asahi.*' => 'Asahi Linux',
        'nobara' => 'Nobara Linux',
        'devuan' => 'Devuan Linux',
        'raspbian|raspberry pi.*' => 'Raspberry Pi',
        'proxmox.*|pve' => 'Proxmox',
        'tails' => 'Tails Linux',
        'parrot.*' => 'Parrot OS Linux',
        'mx( linux)?' => 'MX Linux',
        'neon|kde neon' => 'KDE Neon Linux',
        'steam\s?os' => 'Steam OS Linux',
        'rocky' => 'Rocky Linux',
        'alma\s?linux' => 'Alma Linux',
        'cent\s?os' => 'Cent OS Linux',
        'oracle.*' => 'Oracle Linux',
        'alpine' => 'Alpine Linux',
        'void' => 'Void Linux',
        'solus' => 'Solus Linux',
        'qubes.*' => 'Qubes OS Linux',
        'open\s?wrt' => 'OpenWrt Linux',
        'true\s?nas.*' => 'TrueNAS',
        'pure\s?os' => 'Pure OS Linux',
        'tuxedo.*' => 'Tuxedo',
        'chrome\s?os|chromium os' => 'Chrome OS',
        'android' => 'Android',
        'debian' => 'Debian Linux',
        'fedora' => 'Fedora Linux',
        'arch( linux)?' => 'Arch Linux',
        'gentoo' => 'Gentoo Linux',
        'pop!?.*' => 'POP OS Linux',
        'mint|linuxmint|lmde' => 'Linux Mint',
        'zorin.*' => 'Zorin OS Linux',
        'manjaro.*' => 'Manjaro Linux',
        'elementary.*' => 'Elementary OS Linux',
        'nix\s?os' => 'Nix OS Linux',
        'kali' => 'Kali Linux',
        'red hat.*|rhel' => 'Red Hat Linux',
        'open\s?suse.*' => 'Open Suse',
        'suse|sles|sled' => 'SUSE Linux',
        'deepin' => 'Deepin Linux',
        'slackware' => 'Slackware Linux',
        'aosc.*' => 'AOSC OS Linux',
    ],
    'bsd' => [
        'pf\s?sense' => 'pfSense',
        'opn\s?sense' => 'OPNsense',
        'true\s?nas.*|freenas' => 'TrueNAS',
        'ghost\s?bsd' => 'Ghost BSD',
        'free\s?bsd' => 'Free BSD',
        'net\s?bsd' => 'Net BSD',
        'open\s?bsd' => 'Open BSD',
    ],
    'maker' => [
        'gigabyte|giga-byte' => 'Gigabyte',
        'asustek.*|asus' => 'ASUS',
        'asrock' => 'ASRock',
        'micro-star.*|msi' => 'MSI',
        'evga' => 'EVGA',
        'super\s?micro.*' => 'Supermicro',
        'alienware' => 'Alienware',
        'dell' => 'Dell',
        'hewlett.*|hp|hpe' => 'HP',
        'lenovo|thinkpad' => 'Lenovo',
        'acer|packard bell|gateway' => 'Acer',
        'apple' => 'Apple CPU',
        'framework' => 'Framework',
        'razer' => 'Razer',
        'fujitsu.*' => 'Fujitsu',
        'panasonic' => 'Panasonic',
        'sony|vaio' => 'Sony',
        'lg|lg electronics|goldstar' => 'LG',
        'samsung.*' => 'Samsung',
        'xiaomi|timi' => 'Xiaomi',
        'system76' => 'System76',
        'tuxedo.*' => 'Tuxedo',
        'raspberry pi.*' => 'Raspberry Pi',
        'radxa' => 'Radxa',
        'google' => 'Google',
        'rockchip' => 'Rockchip',
        'huawei' => 'Huawei',
        'innotek.*|virtualbox' => 'VirtualBox',
        'vmware.*' => 'VM Ware',
        'parallels.*' => 'Parallels',
        'qemu|bochs|red hat' => 'QEMU',
        'corsair' => 'Corsair',
        'kingston|hyperx' => 'Kingston',
        'crucial|ct\d+\w*' => 'Crucial',
        'micron.*' => 'Micron',
        '(sk ?)?hynix|hynix semiconductor' => 'SK hynix',
        'western digital|wdc?|wd_?(black|blue|green|red)|wd[cs]?\d+\w*' => 'Western Digital',
        'seagate|st\d{3,}\w*' => 'Seagate',
        'sandisk' => 'SanDisk',
        'kioxia' => 'Kioxia',
        'toshiba' => 'Toshiba',
        'benq' => 'BenQ',
        'aoc' => 'AOC',
        'philips' => 'Philips',
        'eizo' => 'EIZO',
        'iiyama' => 'iiyama',
        'viewsonic' => 'ViewSonic',
        'nec|nec display.*' => 'NEC',
        'tp-?link' => 'TP-Link',
        'netgear' => 'Netgear',
        'cisco' => 'Cisco',
        'ubiquiti' => 'Ubiquiti',
        'marvell|aquantia' => 'Marvell',
        'broadcom|netxtreme' => 'Broadcom',
        'qualcomm|atheros|killer' => 'Qualcomm',
        'mediatek|ralink' => 'Mediatek',
        'mellanox|nvidia' => 'Nvidia',
        'intel' => 'Intel GPU',
        'microsoft|surface' => 'Microsoft Windows',
    ],
];

/** The name of the picture, or $otherwise when no rule fits. */
function logo_name(string $kind, string $text, ?string $otherwise = null): ?string
{
    foreach (LOGO_RULES[$kind] as $pattern => $logo) {
        if (preg_match('~(?<![a-z])(' . $pattern . ')(?![a-z])~i', $text)) {
            return $logo;
        }
    }
    return $otherwise;
}

/** The picture for a system. Reports give Linux as "Linux" with the distribution in the version. */
function system_logo(string $os, string $version): string
{
    $name = strtolower($os);
    if (strpos($name, 'win') !== false && strpos($name, 'darwin') === false) {
        if (stripos($os, 'server') !== false) {
            return 'Microsoft Windows';
        }
        foreach (['XP', 'Vista', '7', '8.1', '8', '10', '11'] as $windows) {
            if (stripos($os, $windows) !== false) {
                return "Windows $windows";
            }
        }
        return 'Microsoft Windows';
    }
    if (strpos($name, 'mac') !== false || strpos($name, 'darwin') !== false) {
        if (preg_match('/\b(10\.\d+|\d+)/', $version, $m) && logo_file("Mac OS $m[1]") !== null) {
            return "Mac OS $m[1]";
        }
        return 'Apple Mac OS';
    }
    if (strpos($name, 'bsd') !== false) {
        return logo_name('bsd', "$version $os", 'BSD');
    }
    if (strpos($name, 'linux') !== false || strpos($name, 'unix') !== false) {
        return logo_name('linux', $version, 'GNU Linux');
    }
    return 'Unknown';
}

/** Where the picture is, for use in src="", or null when there is none. */
function logo_file(string $name): ?string
{
    return picture(["icon/$name 128x128.png", "icon/large/$name.png"]);
}

/** A lighter version for dark mode, for logos with dark lettering. */
function dark_logo_file(string $name): ?string
{
    return picture(["icon/dark/$name.png"]);
}

function picture(array $files): ?string
{
    foreach ($files as $file) {
        if (is_file(__DIR__ . "/../$file")) {
            return str_replace('%2F', '/', rawurlencode($file));
        }
    }
    return null;
}
