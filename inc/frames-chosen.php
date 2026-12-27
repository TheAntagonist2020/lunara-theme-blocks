<?php
/**
 * What was chosen by eye for the walls of films (inc/frames.php).
 *
 * `second`: a film with two reviews has two scenes on a wall. Its older review => a still at TMDB.
 * `points`: file name of a still => the point that has to stay in view, from the left
 * and from the top, 0 to 1. A still that is not here uses inc/oscar-calls-focus.php.
 * `tours`: the films that light up one after the other on the page of a critic, for the
 * order by score and for the order by director. The first one is there when the page opens.
 *
 * @package Lunara_Film
 */

return array(
	'second' => array(
		30264 => '/eKcjraB5c7s6kIzb9SPU5R1yKwW.jpg', // Bugonia
		30267 => '/ySxa0EenHHqt6h792Ot7bnvMqwr.jpg', // Eddington
		33121 => '/a5KeW0xYrK6Vmf25fr2aI9uMVQO.jpg', // A.I. Artificial Intelligence
	),
	'points' => array(
		'1CIaRYKf3zg2Xyce1CSfCMg2Vfw' => array( 0.73, 0.26 ), '1K3CXwt3c1CsZg2b0iSu8FXHYW' => array( .70, .34 ), '1LuNx6adR3mNYgtSI99UaRAAK50' => array( .61, .22 ), '1oKLEA9JOhvaBwLpqjROisvWMy7' => array( .38, .29 ),
		'1qJq3rydLtzi3opdKaw64lklzO6' => array( .55, .45 ), '1wva7t27fth9LmShEGwjwxXrCDM' => array( .66, .50 ), '2L8U8rUyWeFTb6n1egTNeJsEsvj' => array( .74, .36 ), '2X11KuZOTENZ06Y1AZy6zhi4txL' => array( .62, .24 ),
		'2t25zHKX3PAUZWppuLD36JGdgCA' => array( .42, .33 ), '2tE0A6WjLowwQOUY8se1Xlf3O6U' => array( .63, .33 ), '2x7X6lfIlYyQQUrrGiuzpHoXoQ8' => array( .34, .30 ), '30jbD8Er4aB7FbfUbyZLORMDnJN' => array( .40, .26 ),
		'34HymsihCLtlIo5Z6TcteXJZAye' => array( .41, .32 ), '39Niij05MXfibXBsHiUU0Ml0POX' => array( .35, .46 ), '3AbX7ggwaugyefxcJwuherbGptz' => array( .52, .42 ), '3IKq7NATMr8oiLoPPT7kLNrYReA' => array( .66, .45 ),
		'3VAMRmDUSvDfIRpSy4SIUIG6caf' => array( .72, .50 ), '3lEV4CoKoeT2cZ4fbKEJugZcw6Z' => array( .48, .38 ), '3m9hY5uixci0XpUawRG0mGEUe4r' => array( .59, .41 ), '3pDfu71mrzSuFYyIfnKEjt8z4BC' => array( .58, .48 ),
		'45He7gApNQyDbqCDjxew9BnHzjf' => array( .36, .32 ), '4E5RVsSUG1A4Adwbqupu5w6kofZ' => array( 0.67, 0.27 ), '4EJm49dzPr4GUYi4nvpueeT0zmq' => array( .66, .38 ), '4F9vrCLgqyzPA0WzE0sCbEtbAcF' => array( .62, .80 ),
		'4KLlHifB1kgMtWl3YnY8JinOj65' => array( .63, .38 ), '4L9E7F3Jj0C3VXKxCMXkrqcMJF7' => array( .50, .49 ), '4N2FuCTuqH3h4dw9XPFtsnDPSz7' => array( .57, .48 ), '4NybrtAXRtJd2h83fOTPGftz3LI' => array( .53, .45 ),
		'4PCO7tewIGnE6ySjVf2DbJ3pjqq' => array( .86, .30 ), '4XPNNt0zfZKBqxxVWaQALd57UHl' => array( 0.63, 0.34 ), '4YyuSadBoc5k6krj0REcYH15DXG' => array( .42, .40 ), '4ycpMe25LYpzGW42U9amyW9gM53' => array( .50, .45 ),
		'57fhbxl9is7W7ur5v6UuvlNsoSg' => array( .50, .33 ), '5AhkjcqqRxBdpYZ0TeOuTCuOUYq' => array( .58, .51 ), '5CQ6Qn1ujXRs21BtvAuJxHfL1sF' => array( .42, .40 ), '5OpwpwAtayMBOkWYr0E3NWIC42f' => array( .33, .25 ),
		'5Pan7YhlirewiRShftgZ88T1ljs' => array( .60, .25 ), '5RPXs9g0sZ9Woo4pNLxdXdge7tc' => array( .34, .19 ), '5ZNzWllcMQw7ah0jIEkAhxHNQHl' => array( .60, .45 ), '5aa0Dp2weJuVqnaKH7DOjealBme' => array( .47, .33 ),
		'5eOmRCywbCvWhrK6e4XbAy5gPhP' => array( .64, .24 ), '63lXRzmFrLUjGP7LcyThifHY1dm' => array( .65, .25 ), '69Mdg9vH6yQx08DwK02RlqO9CPp' => array( .51, .23 ), '6ITVHoipvxAS8luzKtHTbPaHLtT' => array( .83, .55 ),
		'6KTY6ld8Hu8XmgnzXVXS9frI3L8' => array( .41, .25 ), '6VJ9Xn309Wav8jWP9SZ5O5OuzQM' => array( .76, .42 ), '6mGrtUiEUnCGJcu1WAxBiHbW9Li' => array( .74, .20 ), '6memD9ZtUvAfwSxgGVarJulcNIy' => array( .50, .32 ),
		'6vvt0ghvrrzEB8Z1BLvmHOWUdxw' => array( .39, .21 ), '6xSXlh5cdkp4Iydf5EsKoas0Rhw' => array( .58, .32 ), '6y12VQe51nAbDmu670oFnn7vAiL' => array( .50, .50 ), '711jYfJrsY5x2R0Yh0pFeJTPWA7' => array( .37, .35 ),
		'73BClq9FOcrWrutnpiqhCNEWEwJ' => array( .50, .41 ), '747dgDfL5d8esobk7h4odaOFhUq' => array( .44, .33 ), '7BYtnXUfweV6EryNYDpZFeS31Ia' => array( .69, .27 ), '7afPprGYTKItB18o52E3crJa43I' => array( .50, .38 ),
		'7iClHGVKlRlrxx5znkbZOJmh795' => array( .49, .38 ), '7iE6YpOuvTUpC4mLxYzYpJExTnh' => array( .83, .52 ), '83GCEvTRjfvfHF2Ukl4Hi9effV3' => array( .51, .20 ), '84XcRwKHAw4VXdKOYTSW5ARxFEt' => array( 0.48, 0.52 ),
		'8BzzFlxgTp4pzKcsbA4s5WH6lGw' => array( .58, .25 ), '8S35G2CNGVGPGyuF6gtqa1WGnLO' => array( .73, .32 ), '8Tfys3mDZVp4tNoH2ktm06a0Tau' => array( .56, .44 ), '8Y1S9BtmTOh86irwFo7CJ01YPXF' => array( .72, .28 ),
		'8ZU8SjPaxTKWBedU9oCohrLc3CF' => array( .57, .80 ), '8aQQ6VEcmCsiUMPRCymVSaNxA62' => array( .77, .20 ), '8dlna8rRcf5gDCRzEsjtHizpj1X' => array( .48, .39 ), '8h0jA549pc2qbV5Yu1xJQnA7DLT' => array( .75, .35 ),
		'8p1btPA5ME6OsfAmL3bcf7P2yoP' => array( .38, .42 ), '8yjHiSuSEhzR916LcIecuQ8tETG' => array( 0.46, 0.42 ), '91iy9F1JOG1dvM6M6JNYgvScZpK' => array( .51, .26 ), '94StdvZvd7UMR3MqPiBzJjT5j2O' => array( .53, .28 ),
		'9Af18iD8SBYGEm8U2pHOx8SKmZO' => array( .51, .52 ), '9NNANDW2EjoQxLY0ZnN8eHTBCGZ' => array( .46, .48 ), '9SSAkpzEWFS3k56kBuR5eSKwbRT' => array( .52, .30 ), '9j7bPqtsbIzhMwVYD6deKsGhzys' => array( .56, .54 ),
		'9t6drsYN58jO9ZSRu8Gs5f2XgzQ' => array( .62, .44 ), '9udCLTxTFl28RxnK8Q05E154ZGa' => array( .59, .53 ), '9xLGFNXdA8NfnL8hqJk5TZX8m0f' => array( .65, .42 ), '9xRxI5AaFZCzFqex2A9t7tbjHiJ' => array( .38, .34 ),
		'A1bWhTFQKkhF1yhSKWosSyzn2Hp' => array( .42, .45 ), 'A3SFGbU7HVnqn176Fg3PDYgj9c6' => array( .42, .42 ), 'A7I8RooQqiNuX2fg7GdkZG1GEaT' => array( .55, .32 ), 'GOwNU7Z9G3ORjNxdZnURfuIGS6' => array( .62, .75 ),
		'MJcERawyqGqJdPsOBc0C449hQ9' => array( .42, .46 ), 'NRjTMpsDwym6W7x4UCp0n5BNiV' => array( .52, .42 ), 'Z0u6taw8aT2gnBDYS6jRjSn6Nv' => array( .65, .21 ), 'a46L587688xUVIS36gTf0brTXFd' => array( .50, .42 ),
		'a5KeW0xYrK6Vmf25fr2aI9uMVQO' => array( .54, .42 ), 'aAoIuvD8Qyy0RBJwZSq6lCSyvjV' => array( .61, .50 ), 'aFZZrbHkv5j0KxJ2sfRXv9AuyJ3' => array( .58, .52 ), 'aPRjCbuVLBQUITOLkINvxPIxv9V' => array( .46, .42 ),
		'abQRqJuwBL13vddSzXipImlDQEr' => array( .50, .33 ), 'ap6Zc5NDOfbZaMhkRDyghbGeLf0' => array( .49, .31 ), 'atvEgnjjXN5QvFDThXVz4nyU9yi' => array( .56, .34 ), 'b1aJXKatUUHQREOI3auOdf5JEaQ' => array( .28, .42 ),
		'b2779s6FZGDf7xn4LZDQkTYsL0E' => array( .54, .38 ), 'b77D9wnSgxGJNAqIhlBmXGuUtjJ' => array( .69, .35 ), 'bBQHALHRAaaORlPNXv7fNcRXYdx' => array( .50, .54 ), 'bOqTOVkHAL4z87P0Opf6q5mIeRy' => array( .40, .32 ),
		'bPW6HcI0E1eklEle61LVQuD1Cwc' => array( .50, .25 ), 'bajke0ThKJ2V2iHE9DDYOJGdS7a' => array( .47, .39 ), 'bkma3r5ab6HBwjJakM4SRFCar2d' => array( .74, .32 ), 'bkwPXxNFzYyRiPGrYnO8c0CJrgF' => array( .14, .36 ),
		'blDh1uFq7gHamoQhv6M0fnr3Gut' => array( .51, .50 ), 'bp5spmuSz7lWWyWgF6aV3kTN8So' => array( .54, .39 ), 'bpll0oy6gHwLvypfFNfT2QI4VkT' => array( .35, .33 ), 'bqmzHFcvXAiu9z9OKac5A0HrhNB' => array( .50, .42 ),
		'c50u06FlEwNhA1q1dTmWOxTStQe' => array( 0.52, 0.72 ), 'cEH8LafBTXejtpLtzSCklGQCzq8' => array( .25, .53 ), 'cEsnLkTCJ4jh9Oym7nPAPGnOMm3' => array( .47, .55 ), 'cJGXeC2nPWBC2dZdA1i3MI5aRZC' => array( .57, .24 ),
		'cM6vbSWGLC8hPpfdKPwYrS6YmhC' => array( .67, .50 ), 'cMZI5VrSv4L8ioHApQLqUkNS99o' => array( .53, .22 ), 'cW1XlxgvxZIFkakYc9yrLpDoYhK' => array( .47, .39 ), 'cewy2MrgpiWuJioJCDImUkwj8mK' => array( .32, .50 ),
		'ckVlt79HSfP8rKSAaJ2NRokfhlz' => array( .30, .48 ), 'clfVHVLNzs7wxocHNjSxeBZYjwh' => array( .70, .55 ), 'd5MRqVc6BvzKgsrhSQGgaY7gWWk' => array( .67, .35 ), 'dEkFlZzj2cb5F7SShvqkL54E4lr' => array( .48, .38 ),
		'dGaV9hfxztBIaCs0MsMlamRw9hC' => array( .54, .33 ), 'dKA2VRJFVv9BGsrRtYQnpryPKQd' => array( .45, .42 ), 'dNplOw9U5IzlY7nNiaMS0JSVobp' => array( .54, .52 ), 'dVOlJVHYRWx7DhMQRNLnbf5bT1q' => array( .51, .66 ),
		'dfzyELOXqzWYH5LnfgQl3io1oS4' => array( .52, .35 ), 'dnCe6kf8voirTboRJcSIevufgzv' => array( .51, .35 ), 'dojVTVK4H2Q0tx2A9NJSnI79OPm' => array( .53, .53 ), 'e4GdyAtLXbaTW1RmZIc8Atf3EFZ' => array( .50, .52 ),
		'eGX66zonvc4bXg3rM08RUxdYSDx' => array( 0.47, 0.36 ), 'eKcjraB5c7s6kIzb9SPU5R1yKwW' => array( .31, .35 ), 'eLVKuHGx9k8JgLk5JINQDmh9tRH' => array( .42, .31 ), 'eS3xZQ1C8lt6mm4K5lTmjbYn2HE' => array( .65, .16 ),
		'edkqHFSucjxSzA7nyJbGVPLLQns' => array( .50, .76 ), 'eeGRpU64sIrRApjWXvTpK5Lep2K' => array( .39, .30 ), 'exnFsbb9c3fDutTsgtJSWcDmZm0' => array( .32, .51 ), 'f9SoRyh5M7Scjy5LS2dG8Jc6ZK6' => array( 0.57, 0.60 ),
		'fBI3coeX5Zu5BxUfgyy0qlTfQ0c' => array( .55, .62 ), 'fLhiNfHBTC2bncrQM4bgXqJh2Hv' => array( .76, .33 ), 'fPfDB0IHOqvmKIzFP9CA51OOS1N' => array( 0.51, 0.50 ), 'gAsHuCQMN7mv4uFIvM4ACQ09hPr' => array( .45, .33 ),
		'gDkePcszTeHCiYzaWdv59zkCk4H' => array( .17, .44 ), 'gMC4KIdHsj37w3kPI7mRUJLC57Q' => array( 0.50, 0.32 ), 'gccL2a4QTFX0ILQJDtoph7dOWI2' => array( .30, .72 ), 'h3weAFgg06GqchI2xDfufBgSFTj' => array( .83, .49 ),
		'hHDNOlATHhre4eZ7aYz5cdyJLik' => array( .49, .51 ), 'hTCr9dDf0EcBGZSUaY0YCeBjBr5' => array( .63, .34 ), 'hiKmpZMGZsrkA3cdce8a7Dpos1j' => array( .70, .30 ), 'hmZnqijPaaACjenDkrbWcCmcADI' => array( .51, .40 ),
		'hnzJ4tNnVuEwM1EYXNzWURCfVCv' => array( .47, .30 ), 'huocnMsdnEIwCmk8UpltSvaNFpS' => array( .51, .24 ), 'hwSNOOACfmHQNVoTOVTY1JKt00V' => array( .57, .45 ), 'hzr7GhCoWTeQQMKDR6LXhN8x9fs' => array( .58, .25 ),
		'i41m2x88wpACCDh9WpsPd6tDR6B' => array( .76, .50 ), 'iN9N6Y83frN3wb0tveCJ8r6lwzJ' => array( .57, .38 ), 'jB5zHG1eHh0OC1S61itXNApZlLD' => array( .51, .56 ), 'jGazNahzOmuFu9wEOHcQLLybHGF' => array( .51, .48 ),
		'jU8MC5uSgBkZXyZYGtZgMsMsfeN' => array( .26, .33 ), 'jXZm8kT2mF6muGI0olciS0tJrsB' => array( .74, .55 ), 'jar44Lxwhhqu7wNA12AEOgvKsKR' => array( 0.50, 0.28 ), 'k8azyHZ8T7bQeUh9GPnSfc5zA6' => array( .80, .25 ),
		'kaZriH2RdAy151JXKQxMKR31gV7' => array( .50, .25 ), 'kk3Z0sajmbO5U7CwijC1yxtgHj6' => array( .73, .60 ), 'kkoiH8ZWxJ9WSAjOadGtuHUQxbm' => array( .50, .13 ), 'kmLssINCNdXnIDjWkBsk6LUNSbe' => array( .50, .27 ),
		'kpzMKQyKbtaxf9OpJo0fiosSCMK' => array( .32, .41 ), 'kqn3odoKHHMnwbYKOXHQYFdk9PP' => array( .55, .42 ), 'kwNIQW7egAmI66sb0zIugMbpCfU' => array( 0.54, 0.20 ), 'l7YISsScUdvsyHoLlM7x4PIqbiA' => array( .36, .40 ),
		'lEwqBGNR65KZv6Ej5ufcmhZu2y2' => array( .70, .33 ), 'lI8L36rpazvNW5XG1268IDN1if7' => array( .51, .52 ), 'lQUsfSUcai6ZOHQHgobSlF0IDUV' => array( .63, .24 ), 'lavWAUXVe7vHlKhZEGmfVLaVd4S' => array( .74, .46 ),
		'ldx6hMlGnsqUhG0rgcY8pPhCF5M' => array( .50, .26 ), 'mJDCrEFKHUqoZe4xyI8CE47pw7P' => array( .50, .40 ), 'mRRFX4LHJTEEnIfYI7dMCRvAdD3' => array( .46, .57 ), 'mUkYlB3Ofim9qjgdqKwumfuhabS' => array( .65, .45 ),
		'mVjkQx4lUgoJYcXObFUjd3nstJp' => array( .49, .50 ), 'mcPzbVjIlBT6IdY9Mi5rC7zYvYy' => array( .50, .45 ), 'meeileDF37uB8ykIs4iFb713ABO' => array( .68, .29 ), 'miayZ4OPpHgPATEqnWoLAvEKmxn' => array( .49, .20 ),
		'mjVIlewPMlmTR6PCggsasmaMcac' => array( .34, .55 ), 'n7p6UTAZtkeoHkwCO42BEQaMFJY' => array( .37, .22 ), 'nMKdUUepR0i5zn0y1T4CsSB5chy' => array( 0.69, 0.38 ), 'nU7902hYUFmp8lGZV21FciLCX6E' => array( .57, .40 ),
		'nogFh7eQFbBm0wTr9bb6YlnNoiI' => array( .23, .22 ), 'o5zvZFVlAsHjv2yXaCMc6AySP7b' => array( .67, .30 ), 'oCKZAdUROqdlTcUOstqJ1gM8JQt' => array( .60, .42 ), 'oDoXRvdLjV795MEZM4UA1mZ7TSL' => array( .57, .45 ),
		'oGMomeS7bE43eN8SGJUaKvQnmud' => array( .38, .23 ), 'oJiUsbIAK9PGHTH0mfjecYfwwYC' => array( .57, .35 ), 'oKTLX6xp0H2VFohjKlJfSOxbxt7' => array( .68, .42 ), 'oSaXm7IK75DAGrPqohg39azR7OO' => array( .50, .30 ),
		'oXQz8dPAhABea6BJMoFulyNRGT3' => array( .61, .22 ), 'oZIXTk9bLk2TzuVddJzl8kKGgeJ' => array( .62, .65 ), 'obtEtmRbaa6Y0GETpDklXuvUiIT' => array( .57, .35 ), 'opH1xkjH3I7U8UXFPKC6NYTCJXB' => array( .50, .42 ),
		'p5ozvmdgsmbWe0H8Xk7Rc8SCwAB' => array( .51, .34 ), 'p9V8ygnaFlNVnlfJh2oOvdYfTBF' => array( .50, .45 ), 'pB8JtF0uedGERBV4FcPaKU5gh8u' => array( .51, .35 ), 'pEZ2w4DGCJD4DoK7ifQZLUDT7oK' => array( .27, .30 ),
		'pMlCbasyAqBLV18CLEkDm07VKtn' => array( .51, .35 ), 'pRMe2ZnH6ifrlJzity0lWyIGI3c' => array( .40, .76 ), 'pYgj8e2Y6RufnSyOA6OnzmxFXxZ' => array( .49, .52 ), 'pfAqGSpI8xRzaAkfc1E2E08qshN' => array( .57, .24 ),
		'pu6twJJq87vzYvtu0OftcN0AkNU' => array( .73, .35 ), 'pwLqYKmXNk6VXrOxbc3mtdlFB4s' => array( .51, .45 ), 'qBayL198ACrAVX9ixzFPYtqvxQX' => array( .54, .20 ), 'qDoYSKJ72jYNwf6Vi0Uh5a3EjQz' => array( .47, .32 ),
		'qKWDHofjMHPSEOTLaixkC9ZmjTT' => array( .50, .32 ), 'qVgZu5BTx6pu4owCvVOm4zjTfOi' => array( .72, .49 ), 'qqHFLg90IUSoTmSMpKOOW5RyqN3' => array( .49, .38 ), 'r3xsFBD1VTUusk393bBc7SsDUJe' => array( .58, .24 ),
		'rGPa3Xw3hLT3MF7uUAHcF6VMYqf' => array( .50, .62 ), 'rTRgEAib4t4bUerBRhTizOIpnYr' => array( .49, .35 ), 'rYIySejPHVlRKhcXCL75Omhwkag' => array( .24, .40 ), 'raL07Akg9iTNejmT9X6atebdLBD' => array( .53, .27 ),
		'raph7qjAGTMXaIjVxt6ZDSXRzUr' => array( .50, .41 ), 'rixdSlXO2jSbZJCc6feXtpp0eT1' => array( .71, .38 ), 'rwwkWkmecrH9glp5XJGZx3nPLhW' => array( .70, .36 ), 's6ly8laenkHWlIBRkLSfIuEMLC6' => array( .59, .49 ),
		'sC0b8iPUHfZdD8kseLiHw3N8gkp' => array( .48, .42 ), 'sDClXq6niPCHY2I6wwbYw2FZUU2' => array( .70, .25 ), 'sIwFcU1pql5a3LdZGxsRKi9JfTL' => array( .24, .35 ), 'sNZfG3mDCG7BC3xiwPj52QK76Sx' => array( .48, .45 ),
		'sO2coXOiWWZL0sr6RsWTS3tu0J9' => array( .62, .28 ), 'tG4e51DQ1PYwqwPCZu98GJOHFb5' => array( .61, .30 ), 'tOPAmt43qfUxguyuA2o1bsnU5hp' => array( .77, .25 ), 'tTfnd2VrlaZJSBD9HUbtSF3CqPJ' => array( .58, .38 ),
		'tTx9LSJ6qRhs37UBWWongBrqeqP' => array( .76, .35 ), 'tYuC9kUwqhpDQ3pv1kLMqyMF1Jw' => array( 0.73, 0.57 ), 'ta7D0xKKfuzpHSipIMbTGmxVzgs' => array( .55, .45 ), 'taOYgqsAQz5nugWXw3KnS6VmJmx' => array( .48, .31 ),
		'u6Mtbjrfk7ccaeUrUG527DDMJJd' => array( .60, .46 ), 'uOc2OpI5Js8481mL8G8XMJvZI8j' => array( .24, .61 ), 'uaIcxbF4LTdMBsiLyXROCQ7mEhZ' => array( .77, .22 ), 'uoTZOIXnkcTgJe1emITpsQq7sPu' => array( .77, .25 ),
		'v0NEB75SZjxY8GS3ho8WeEvjIT3' => array( .49, .47 ), 'v4u9FnSOpLEjPIAhbKClM45LJoJ' => array( .69, .45 ), 'v8H2nAJnqUnmPJRrQInNYpXMzOL' => array( .84, .55 ), 'vFuBIr3zHFaO3amAouIVUaRrtey' => array( .78, .42 ),
		'vb8ynrTs7xp7gaEIplf0zcjJZeh' => array( .40, .37 ), 'vhrUplx9zpNJaL6F6jfN11tW7q4' => array( .64, .22 ), 'vmBSlRZYKfNdaDZ7wGkrSNbmdMI' => array( .36, .38 ), 'vpRMzPqHC03I7hPPET4Av2OT8dI' => array( .50, .30 ),
		'vuUDwAi9UgLyNN9xZLtKTaLQWnl' => array( .89, .78 ), 'w9mbI6pDCpSawlGKujDuF0Yc8IX' => array( .63, .28 ), 'wLby783vBMk8KsRhN4E0cwCIr7k' => array( .68, .26 ), 'wWjTqbbk7C28e9jWknQUrX5qiQb' => array( .35, .30 ),
		'wXTaGcqX3jvdXSKCJAkl5jZyrKp' => array( .50, .32 ), 'wmyNyzLUeolbp3XAz0UD4RFS5a4' => array( .55, .50 ), 'woYGBHERSMhIHqmkkRCbCXp81l4' => array( .46, .43 ), 'x4biAVdPVCghBlsVIzB6NmbghIz' => array( .54, .24 ),
		'xBwtP27cx8WfjHJVFkpuV6F1RES' => array( .63, .33 ), 'xJzlBv52li9iROOrmie2FOkSLYO' => array( .22, .35 ), 'xNZcJHhDB1S9bpfMgwWZdXHSYT9' => array( .28, .40 ), 'xQyGkQ8ICa4lgifGr3oZjkm3AJ2' => array( .37, .53 ),
		'xTZvY5qVsOKinCuYgx9GZ9opXiM' => array( .51, .13 ), 'xYUbSEhUTlP2YJO1HB58DLAnLml' => array( .45, .30 ), 'xrEbvlJepnCV35H8BDNX8aOUjoF' => array( .49, .48 ), 'xslNxb3T3HW8dt70ybbR5lrBJRj' => array( .65, .28 ),
		'xugEpZk9YQ0DIz1aFvH5HGkqpZK' => array( .61, .61 ), 'ySxa0EenHHqt6h792Ot7bnvMqwr' => array( .58, .40 ), 'yf5I5VHllK4h5VdbxHfQ40RBTe8' => array( .50, .41 ), 'yiCfbFgAQpT0PWqdLJTggikMMOX' => array( .51, .52 ),
		'z2WReSrav4Wgy4NwLDvgw8Y5KUh' => array( .53, .42 ), 'z9SAKotNAbY4jJWOCeEyHNyCPCs' => array( .50, .62 ), 'zIUigIht3f9osNGyleF6B3jBbl7' => array( .34, .35 ), 'zQNo3SwAoPPlpmqWpJaG2hCiqbi' => array( .39, .26 ),
		'zfGmMLe7oqUTGfSzQqFkDzVBHl9' => array( .66, .30 ), 'zge22pkYysHlU2c7kLxRFDKOSZI' => array( .58, .28 ), 'zh6IdheEYinU4TPtorWsjx6qPQE' => array( .71, .34 ), 'zhoMwQofjgVec5Sin05hWECJtVQ' => array( 0.42, 0.68 ),
		'zi2oYYNSSv7t44iSt5YrxHX9PYs' => array( .55, .29 ), 'zmflkvm6rF6PEBx3f00V6hleV2l' => array( .45, .35 ), 'zpkUscxB4Is9HMbrSkCoWHRIGOw' => array( .70, .32 ),
		'monkeybackdrop' => array( .56, .47 ), 'Toy-Story-5' => array( .56, .51 ), 'backrooms-backdrop' => array( .58, .28 ), // Own uploads.
	),
	'tours' => array(
		'score' => array(
			'tt0060196', // The Good, the Bad and the Ugly
			'tt22207786', // Red Rooms
			'tt3397884', // Sicario
			'tt8772262', // Midsommar
			'tt15398776', // Oppenheimer
			'tt0116282', // Fargo
			'tt1160419', // Dune
			'tt6751668', // Parasite
			'tt10954984', // Nope
			'tt0477348', // No Country for Old Men
			'tt0490215', // Silence
			'tt8178634', // RRR
		),
		'director' => array(
			'tt0468569', // The Dark Knight
			'tt0116282', // Fargo
			'tt0413300', // Spider-Man 3
			'tt0212720', // A.I. Artificial Intelligence
			'tt0498380', // Letters from Iwo Jima
			'tt2278388', // The Grand Budapest Hotel
			'tt5950044', // Superman
			'tt14230458', // Poor Things
			'tt8772262', // Midsommar
			'tt0477348', // No Country for Old Men
			'tt15398776', // Oppenheimer
			'tt0407304', // War of the Worlds
			'tt0405159', // Million Dollar Baby
			'tt22408160', // Kinds of Kindness
		),
	),
);
