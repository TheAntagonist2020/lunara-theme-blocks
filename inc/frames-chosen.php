<?php
/**
 * Stills that were chosen by eye for the walls of films (inc/frames.php).
 *
 * `stills`: IMDb number of a reviewed film => path of a still at TMDB. The wall shows it
 * in place of the wide picture that the review has, which is poster art or says little.
 * `points`: file name of a still => the point that has to stay in view, from the left
 * and from the top, 0 to 1. A still that is not here uses inc/oscar-calls-focus.php.
 * `tours`: the films that light up one after the other on the page of a critic, for the
 * order by score and for the order by director. The first one is there when the page opens.
 *
 * @package Lunara_Film
 */

return array(
	'stills' => array(
		'tt10548174' => '/2rIPm9RsSwlr3Zpf9uYY266pH1Q.jpg', // 28 Years Later
		'tt0399146' => '/dwdZKVRjMqIGLDkdWAU0qs3VdU.jpg', // A History of Violence
		'tt6644200' => '/6NL1YrLlrlEnRRmZ43OT5YLR8zp.jpg', // A Quiet Place
		'tt0264464' => '/eS3xZQ1C8lt6mm4K5lTmjbYn2HE.jpg', // Catch Me If You Can
		'tt0369339' => '/55vfQqilh6KNCxym03v7cMMCTqs.jpg', // Collateral
		'tt31176520' => '/y1LSnnLu4fPMHDEv0FbybDKtxWD.jpg', // Eddington
		'tt6710474' => '/lI8L36rpazvNW5XG1268IDN1if7.jpg', // Everything Everywhere All at Once
		'tt0432283' => '/jar44Lxwhhqu7wNA12AEOgvKsKR.jpg', // Fantastic Mr. Fox
		'tt5052448' => '/bBQHALHRAaaORlPNXv7fNcRXYdx.jpg', // Get Out
		'tt2015381' => '/zJMEtMRlWCjPvump8TPU8II3Mxy.jpg', // Guardians of the Galaxy
		'tt31194612' => '/dg1VXTXSChZG3O5c1Op5kozbi2q.jpg', // Highest 2 Lowest
		'tt5104604' => '/jB5zHG1eHh0OC1S61itXNApZlLD.jpg', // Isle of Dogs
		'tt22408160' => '/dNplOw9U5IzlY7nNiaMS0JSVobp.jpg', // Kinds of Kindness
		'tt0079417' => '/bp5spmuSz7lWWyWgF6aV3kTN8So.jpg', // Kramer vs. Kramer
		'tt0422720' => '/hlbRkinr9YcC3UOc871Df5zu9Ly.jpg', // Marie Antoinette
		'tt0209144' => '/v4u9FnSOpLEjPIAhbKClM45LJoJ.jpg', // Memento
		'tt0477348' => '/aFZZrbHkv5j0KxJ2sfRXv9AuyJ3.jpg', // No Country for Old Men
		'tt1527793' => '/wPkU44Zirk9RizHGyK54vpd13MT.jpg', // No Other Choice
		'tt30144839' => '/hiazLNa1UXuX35OTnMQRKOx3eTk.jpg', // One Battle After Another
		'tt5776858' => '/alXluTpJv6amasXz6zlhZ0fX7WP.jpg', // Phantom Thread
		'tt27714581' => '/f9SoRyh5M7Scjy5LS2dG8Jc6ZK6.jpg', // Sentimental Value
		'tt0108122' => '/uOc2OpI5Js8481mL8G8XMJvZI8j.jpg', // Short Cuts
		'tt3397884' => '/meeileDF37uB8ykIs4iFb713ABO.jpg', // Sicario
		'tt6723592' => '/1g7n02DNWOyrYl8WzXViloEHdSC.jpg', // Tenet
		'tt0468569' => '/nMKdUUepR0i5zn0y1T4CsSB5chy.jpg', // The Dark Knight
		'tt36408401' => '/7C5r61yp3OQT65QpAM2k41X1JKc.jpg', // The Further Mis-Adventures of Cliff Booth
		'tt9243804' => '/al0aXl47cWkf4jnKuPiEZtjWT8j.jpg', // The Green Knight
		'tt14849194' => '/57fhbxl9is7W7ur5v6UuvlNsoSg.jpg', // The Holdovers
		'tt0482571' => '/edkqHFSucjxSzA7nyJbGVPLLQns.jpg', // The Prestige
		'tt6857112' => '/eLpQpZASivsflASdq1gvfdh8uN3.jpg', // Us
		'tt0407304' => '/4v0EIJk1Egy0OcqD22T5fA7iNbZ.jpg', // War of the Worlds
	),
	'points' => array(
		'12RXkIWUXwOHXgAmlxJNIWRGrri' => array( .56, .27 ), '1CIaRYKf3zg2Xyce1CSfCMg2Vfw' => array( .74, .79 ), '1K3JmSNUN8OpjYsCjc0Hy0SYxAb' => array( .50, .40 ), '1Nyjb7aeRKynWgmOl8he5ZcvWLm' => array( .40, .45 ),
		'1RWLMyC9KcFfcaoViMiJGSSZzzr' => array( .49, .21 ), '1SgD8XMa6dDSBKbPU4TDe2cmfGK' => array( .65, .12 ), '1g7n02DNWOyrYl8WzXViloEHdSC' => array( .69, .18 ), '1mCEzHxDcJdkM3Ye7CTeZ04HVBB' => array( .58, .40 ),
		'1oKLEA9JOhvaBwLpqjROisvWMy7' => array( .38, .29 ), '1vXD5HXqkhvsXFHE7KmCPZGPR1e' => array( .29, .39 ), '28PLbMHktbX8TnuEWSiTrRbI4p8' => array( .59, .40 ), '2IIKts2A9vnUdM9tTC76B8tDmuZ' => array( .51, .56 ),
		'2L8U8rUyWeFTb6n1egTNeJsEsvj' => array( .74, .36 ), '2X11KuZOTENZ06Y1AZy6zhi4txL' => array( .62, .24 ), '2dlt9I2ga6hweywz9zsFUz1PVii' => array( .44, .20 ), '2rIPm9RsSwlr3Zpf9uYY266pH1Q' => array( .47, .73 ),
		'2tE0A6WjLowwQOUY8se1Xlf3O6U' => array( .63, .33 ), '30jbD8Er4aB7FbfUbyZLORMDnJN' => array( .40, .26 ), '39Niij05MXfibXBsHiUU0Ml0POX' => array( .35, .46 ), '3N5QNUqS76GFYNoEayfkkJyAyTN' => array( .43, .24 ),
		'3eUyLEF5M0ky3h6KJsWiWzaakB8' => array( .52, .42 ), '3lEV4CoKoeT2cZ4fbKEJugZcw6Z' => array( .48, .38 ), '3m9hY5uixci0XpUawRG0mGEUe4r' => array( .59, .41 ), '3pDfu71mrzSuFYyIfnKEjt8z4BC' => array( .58, .48 ),
		'3tvwsRSIDgwJuaGdh67XZ942UMy' => array( .70, .25 ), '4BSJVRQ3EsHMIVZSiKz1l58jDhg' => array( .71, .34 ), '4E5RVsSUG1A4Adwbqupu5w6kofZ' => array( .72, .41 ), '4EAAwpylq313qrDqpCxulUrXBNF' => array( .44, .38 ),
		'4N2FuCTuqH3h4dw9XPFtsnDPSz7' => array( .57, .48 ), '4XPNNt0zfZKBqxxVWaQALd57UHl' => array( .70, .17 ), '4YyuSadBoc5k6krj0REcYH15DXG' => array( .42, .40 ), '4v0EIJk1Egy0OcqD22T5fA7iNbZ' => array( .74, .44 ),
		'4ycpMe25LYpzGW42U9amyW9gM53' => array( .50, .45 ), '538U9snNc2fpnOmYXAPUh3zn31H' => array( .73, .37 ), '55vfQqilh6KNCxym03v7cMMCTqs' => array( .61, .28 ), '57fhbxl9is7W7ur5v6UuvlNsoSg' => array( .50, .33 ),
		'5AhkjcqqRxBdpYZ0TeOuTCuOUYq' => array( .58, .51 ), '5QEOy0QEpad9QsXeMxuGHPXMale' => array( .50, .37 ), '5RPXs9g0sZ9Woo4pNLxdXdge7tc' => array( .34, .19 ), '5XNQBqnBwPA9yT0jZ0p3s8bbLh0' => array( .45, .48 ),
		'5YZbUmjbMa3ClvSW1Wj3D6XGolb' => array( .47, .54 ), '5a7lMDn3nAj2ByO0X1fg6BhUphR' => array( .50, .36 ), '5dwlH8Krm2bsuc2Pubw2cBb03g5' => array( .62, .26 ), '5fxTB08O7CW1hAcN2MWOKodp1h1' => array( .62, .28 ),
		'5lTZyuBTNOfawsfPT8Q0cIg6qAF' => array( .40, .35 ), '5zkrI7P70j8C03ThBOvrEG6VF8M' => array( .30, .50 ), '69Mdg9vH6yQx08DwK02RlqO9CPp' => array( .51, .23 ), '6ITVHoipvxAS8luzKtHTbPaHLtT' => array( .83, .55 ),
		'6NL1YrLlrlEnRRmZ43OT5YLR8zp' => array( .79, .59 ), '6XjMwQTvnICBz6TguiDKkDVHvgS' => array( .58, .43 ), '6al048Lat3eLVQOuKtc9h6Tu94d' => array( .70, .53 ), '6azpBJGcLx9SKif8h9VMnflBfa' => array( .65, .22 ),
		'6h7w8R4BA7vubEmEEW5vYEjuoz6' => array( .70, .38 ), '6vvt0ghvrrzEB8Z1BLvmHOWUdxw' => array( .39, .21 ), '70N7NT8JPiOD2gr9BzRX8uXwcng' => array( .62, .50 ), '73BClq9FOcrWrutnpiqhCNEWEwJ' => array( .50, .41 ),
		'747dgDfL5d8esobk7h4odaOFhUq' => array( .44, .33 ), '7C5r61yp3OQT65QpAM2k41X1JKc' => array( .38, .25 ), '7N7CtZftqEvgojR3QloukU0oWPg' => array( .62, .28 ), '7lmBufEG7P7Y1HClYK3gCxYrkgS' => array( .56, .79 ),
		'7tWktnLQ81G8pHUkhuTebcTkcB3' => array( .42, .20 ), '83H0C66AcvkwpG2738VCTHMY9uv' => array( .51, .41 ), '83g3gkDw6oc2mxkyB8DSoXQZJHl' => array( .48, .54 ), '84XcRwKHAw4VXdKOYTSW5ARxFEt' => array( .50, .71 ),
		'8Tfys3mDZVp4tNoH2ktm06a0Tau' => array( .56, .44 ), '8VyTWJrNEyV2MTWvniDVp0MpOAe' => array( .50, .38 ), '8ZTVqvKDQ8emSGUEMjsS4yHAwrp' => array( .55, .47 ), '8dlna8rRcf5gDCRzEsjtHizpj1X' => array( .48, .39 ),
		'8j6GP3wOkUDIC7DZDsAyaDsr1el' => array( .62, .12 ), '8uNx4YtClqB9duM4n6jOx8vWvvl' => array( .79, .31 ), '8yjHiSuSEhzR916LcIecuQ8tETG' => array( .50, .15 ), '91iy9F1JOG1dvM6M6JNYgvScZpK' => array( .51, .26 ),
		'9BBTo63ANSmhC4e6r62OJFuK2GL' => array( .50, .48 ), '9IIBboV7MCT0bTxzXHmWK1Hq558' => array( .53, .17 ), '9Qq8InnodUYs8zdam8Zj967i6RO' => array( .35, .49 ), '9j7bPqtsbIzhMwVYD6deKsGhzys' => array( .56, .54 ),
		'9nhjGaFLKtddDPtPaX5EmKqsWdH' => array( .38, .35 ), '9qaTlXgurqg85Ya5AW4Ab8RixqD' => array( .49, .25 ), '9trZvBr44UGedUOiGo3jgSUw13e' => array( .43, .26 ), '9udCLTxTFl28RxnK8Q05E154ZGa' => array( .59, .53 ),
		'A1bWhTFQKkhF1yhSKWosSyzn2Hp' => array( .42, .45 ), 'AeK2MPOpYrOOgZNfFnfwp0L8tNn' => array( .56, .44 ), 'AmYRSICb6OjblGlyAEFiJ4cMfKF' => array( .63, .45 ), 'CZyMhVVpraYDptLpYXxXjgAuCH' => array( .47, .38 ),
		'GOwNU7Z9G3ORjNxdZnURfuIGS6' => array( .62, .75 ), 'MJcERawyqGqJdPsOBc0C449hQ9' => array( .42, .46 ), 'PrMb3oeEluauy0q9ZO5xL33A6C' => array( .60, .25 ), 'aD7FXrm2GErTmzrIFBntPyhAqS9' => array( .39, .35 ),
		'aFZZrbHkv5j0KxJ2sfRXv9AuyJ3' => array( .58, .52 ), 'aMbKYfaexixvsBZKc5whYO7yibR' => array( .32, .31 ), 'al0aXl47cWkf4jnKuPiEZtjWT8j' => array( .53, .56 ), 'alXluTpJv6amasXz6zlhZ0fX7WP' => array( .48, .30 ),
		'ap6Zc5NDOfbZaMhkRDyghbGeLf0' => array( .49, .31 ), 'atvEgnjjXN5QvFDThXVz4nyU9yi' => array( .56, .34 ), 'bBQHALHRAaaORlPNXv7fNcRXYdx' => array( .50, .54 ), 'bOqTOVkHAL4z87P0Opf6q5mIeRy' => array( .40, .32 ),
		'bW93ycPSSi3Hxx1NvlMX5qm2mQu' => array( .45, .25 ), 'bajke0ThKJ2V2iHE9DDYOJGdS7a' => array( .47, .39 ), 'bkUa5ZDqjQPx6rkxs0hM87vaWVa' => array( .50, .23 ), 'bp5spmuSz7lWWyWgF6aV3kTN8So' => array( .54, .39 ),
		'bpll0oy6gHwLvypfFNfT2QI4VkT' => array( .35, .33 ), 'bpp58yHuQmpt6xwggI63mVRw7po' => array( .74, .13 ), 'by8z9Fe8y7p4jo2YlW2SZDnptyT' => array( .55, .22 ), 'c6H7Z4u73ir3cIoCteuhJh7UCAR' => array( .60, .35 ),
		'cDJ61O1STtbWNBwefuqVrRe3d7l' => array( .50, .24 ), 'cEsnLkTCJ4jh9Oym7nPAPGnOMm3' => array( .47, .55 ), 'cLFbDVfhllIMybpo2fkGNzehiQG' => array( .67, .33 ), 'cW1XlxgvxZIFkakYc9yrLpDoYhK' => array( .47, .39 ),
		'cbuX448RKetr5Y5cZkmJEfu3xji' => array( .50, .30 ), 'cyecB7godJ6kNHGONFjUyVN9OX5' => array( .83, .30 ), 'cz4vLJrmaV1zJlRYbxqtvLzeLWB' => array( .60, .38 ), 'd5C5Wsx4fnMRA0tj9BK1kTPcgQe' => array( .44, .30 ),
		'dCgrFY6uTqhEpyhe8MzP1oExyLt' => array( .48, .48 ), 'dEkFlZzj2cb5F7SShvqkL54E4lr' => array( .48, .38 ), 'dGaV9hfxztBIaCs0MsMlamRw9hC' => array( .54, .33 ), 'dNplOw9U5IzlY7nNiaMS0JSVobp' => array( .54, .52 ),
		'dOvEJK2u0slAGTfhdZOjnNgCQet' => array( .59, .41 ), 'dVOlJVHYRWx7DhMQRNLnbf5bT1q' => array( .51, .66 ), 'ddIkmH3TpR6XSc47jj0BrGK5Rbz' => array( .50, .28 ), 'dg1VXTXSChZG3O5c1Op5kozbi2q' => array( .53, .33 ),
		'dojVTVK4H2Q0tx2A9NJSnI79OPm' => array( .53, .53 ), 'drRxbu2OHG0DEENptZ8wI5f0uEU' => array( .69, .52 ), 'dwdZKVRjMqIGLDkdWAU0qs3VdU' => array( .48, .28 ), 'e4GdyAtLXbaTW1RmZIc8Atf3EFZ' => array( .50, .52 ),
		'eGX66zonvc4bXg3rM08RUxdYSDx' => array( .51, .56 ), 'eGljNfNCrPhFYG2RXXmmE0OKu5' => array( .48, .45 ), 'eLVKuHGx9k8JgLk5JINQDmh9tRH' => array( .42, .31 ), 'eLpQpZASivsflASdq1gvfdh8uN3' => array( .72, .29 ),
		'eS3xZQ1C8lt6mm4K5lTmjbYn2HE' => array( .65, .16 ), 'eZzNdjNDvaSoyywy9ICg2UmFwul' => array( .50, .37 ), 'edkqHFSucjxSzA7nyJbGVPLLQns' => array( .50, .76 ), 'eeGRpU64sIrRApjWXvTpK5Lep2K' => array( .39, .30 ),
		'et0G74BxoBgNQEZBkUcVhsgeRFF' => array( .47, .26 ), 'exnFsbb9c3fDutTsgtJSWcDmZm0' => array( .32, .51 ), 'f9SoRyh5M7Scjy5LS2dG8Jc6ZK6' => array( .55, .41 ), 'fPfDB0IHOqvmKIzFP9CA51OOS1N' => array( .25, .50 ),
		'fatz1aegtBGh7KS0gipcsw9MqUn' => array( .59, .31 ), 'feSiISwgEpVzR1v3zv2n2AU4ANJ' => array( .45, .23 ), 'ffQFnAUm2Uu4RU0nijpjPRf9TBT' => array( .61, .24 ), 'fn4n6uOYcB6Uh89nbNPoU2w80RV' => array( .36, .54 ),
		'fx2cEuadZK28VHKkc0F1nFR96i0' => array( .53, .25 ), 'g70uNy3hRqEcU0ilBTtcuBFlizx' => array( .39, .50 ), 'g7prwSflNODkHZI6792MYoU4qoh' => array( .69, .19 ), 'gAsHuCQMN7mv4uFIvM4ACQ09hPr' => array( .45, .33 ),
		'gDkePcszTeHCiYzaWdv59zkCk4H' => array( .17, .44 ), 'gIClklFGYBe0uiOoiP2vtocJbss' => array( .40, .21 ), 'gMC4KIdHsj37w3kPI7mRUJLC57Q' => array( .38, .36 ), 'gkh6Nt8DtY1XT4gQsyFq9XAVJlJ' => array( .68, .28 ),
		'gtdCmYpubVkkvTQ8rdR9tkixDSj' => array( .20, .41 ), 'gxO51FVgADhYGGnnRPIlutVqb30' => array( .50, .32 ), 'h3weAFgg06GqchI2xDfufBgSFTj' => array( .83, .49 ), 'hBkXSnKqv0qP89t6vTWe3wxC0G3' => array( .58, .56 ),
		'hHDNOlATHhre4eZ7aYz5cdyJLik' => array( .49, .51 ), 'hTCr9dDf0EcBGZSUaY0YCeBjBr5' => array( .63, .34 ), 'hXsy4XCCHrUk81XoRhcooyWejao' => array( .42, .33 ), 'hiKmpZMGZsrkA3cdce8a7Dpos1j' => array( .70, .30 ),
		'hiazLNa1UXuX35OTnMQRKOx3eTk' => array( .62, .34 ), 'hlbRkinr9YcC3UOc871Df5zu9Ly' => array( .36, .42 ), 'hmZnqijPaaACjenDkrbWcCmcADI' => array( .51, .40 ), 'hpXBJxLD2SEf8l2CspmSeiHrBKX' => array( .50, .21 ),
		'i0Y0wP8H6SRgjr6QmuwbtQbS24D' => array( .50, .30 ), 'iVped1djsF0tvGkvnHbzsE3ZPTF' => array( .47, .24 ), 'iYdgEUE2W2aJkgqfSjf1x3gFfuV' => array( .43, .24 ), 'jB5zHG1eHh0OC1S61itXNApZlLD' => array( .51, .56 ),
		'jPu8yiadqgzwFPGKJmGo637ASVP' => array( .35, .59 ), 'jU8MC5uSgBkZXyZYGtZgMsMsfeN' => array( .26, .33 ), 'jar44Lxwhhqu7wNA12AEOgvKsKR' => array( .49, .55 ), 'jsoz1HlxczSuTx0mDl2h0lxy36l' => array( .50, .22 ),
		'kIBK5SKwgqIIuRKhhWrJn3XkbPq' => array( .46, .44 ), 'kKF4gEiBDArhONlCcunHVgBp3bA' => array( .70, .24 ), 'kOUV5WbisWMg56d8eB45ZHEVxYq' => array( .60, .76 ), 'kkoiH8ZWxJ9WSAjOadGtuHUQxbm' => array( .50, .13 ),
		'kmLssINCNdXnIDjWkBsk6LUNSbe' => array( .50, .27 ), 'kpzMKQyKbtaxf9OpJo0fiosSCMK' => array( .32, .41 ), 'kwNIQW7egAmI66sb0zIugMbpCfU' => array( .46, .62 ), 'kxQiIJ4gVcD3K6o14MJ72p5yRcE' => array( .39, .26 ),
		'kzeBfhXMRWiykBsqoL3UbfaM0S' => array( .63, .26 ), 'l1Z9PLy8AXiqlZmFEgiGWeSFdSX' => array( .61, .19 ), 'l8rKKMU2M9dDULO9CEtDNdWAEUJ' => array( .57, .26 ), 'lEwqBGNR65KZv6Ej5ufcmhZu2y2' => array( .70, .33 ),
		'lI8L36rpazvNW5XG1268IDN1if7' => array( .51, .52 ), 'lQUsfSUcai6ZOHQHgobSlF0IDUV' => array( .63, .24 ), 'lkDYN0whyE82mcM20rwtwjbniKF' => array( .47, .24 ), 'lqwwGkwJHtz9QgKtz4zeY19YgDg' => array( .37, .16 ),
		'lv3TXqhpaIxkclIHbhN2MRMOemQ' => array( .85, .35 ), 'm8JTwHFwX7I7JY5fPe4SjqejWag' => array( .50, .74 ), 'mDfJG3LC3Dqb67AZ52x3Z0jU0uB' => array( .50, .40 ), 'mJDCrEFKHUqoZe4xyI8CE47pw7P' => array( .50, .40 ),
		'mOYIUiSdoLWynoZIGDZSAAUZ3ss' => array( .83, .58 ), 'mRRFX4LHJTEEnIfYI7dMCRvAdD3' => array( .46, .57 ), 'mY3CRicUMaX3Btxv8yspud75UJu' => array( .50, .14 ), 'mdaBC7yEcorGC4uI9U5CEyfWsvK' => array( .51, .26 ),
		'meeileDF37uB8ykIs4iFb713ABO' => array( .68, .29 ), 'n7p6UTAZtkeoHkwCO42BEQaMFJY' => array( .37, .22 ), 'nHKscpZcAPkh97OsJJjyE5yaVE0' => array( .64, .41 ), 'nMKdUUepR0i5zn0y1T4CsSB5chy' => array( .66, .57 ),
		'neeNHeXjMF5fXoCJRsOmkNGC7q' => array( .52, .26 ), 'nogFh7eQFbBm0wTr9bb6YlnNoiI' => array( .23, .22 ), 'oGMomeS7bE43eN8SGJUaKvQnmud' => array( .38, .23 ), 'oHBhHoNe59VH6bUMazDtJmWOFSS' => array( .50, .28 ),
		'oI5uHu7lrQ0mBBH1c8OHCAkCq4x' => array( .67, .37 ), 'oSFshBf9Wrv5UcmZYAmy28BwSSh' => array( .56, .28 ), 'onq6lsJLX8ay5iwxEbKX3qJKeO9' => array( .54, .52 ), 'oqrYIDH4tvfEzPe1yqT4jzmAWHQ' => array( .60, .21 ),
		'ovtTn2GkzOYsMvAVWl6Bt0jN4Ye' => array( .54, .42 ), 'p5ozvmdgsmbWe0H8Xk7Rc8SCwAB' => array( .51, .34 ), 'pERcOAR1Teg4sLDDqRXj1TBjVsn' => array( .71, .17 ), 'pEZ2w4DGCJD4DoK7ifQZLUDT7oK' => array( .27, .30 ),
		'pYgj8e2Y6RufnSyOA6OnzmxFXxZ' => array( .49, .52 ), 'qAzYK4YPSWDc7aa4R43LcwRIAyb' => array( .50, .23 ), 'qVgZu5BTx6pu4owCvVOm4zjTfOi' => array( .72, .49 ), 'qdyeQg2gWj1L8cDlwU3tI4s0Hub' => array( .80, .40 ),
		'qeQJx07rK2xm8SD2sJxFKhE7gs0' => array( .50, .18 ), 'qqHFLg90IUSoTmSMpKOOW5RyqN3' => array( .49, .38 ), 'r3xsFBD1VTUusk393bBc7SsDUJe' => array( .58, .24 ), 'r7K6Xt0RX4Mw0cAbZVw5cyb1Tux' => array( .71, .31 ),
		'rGPoNNk4fvgG2mvkNAxJJPlszOu' => array( .60, .56 ), 'raph7qjAGTMXaIjVxt6ZDSXRzUr' => array( .50, .41 ), 'rixdSlXO2jSbZJCc6feXtpp0eT1' => array( .71, .38 ), 'rthMuZfFv4fqEU4JVbgSW9wQ8rs' => array( .36, .68 ),
		's6ly8laenkHWlIBRkLSfIuEMLC6' => array( .59, .49 ), 's94NjfKkcSczZ1FembwmQZwsuwY' => array( .50, .55 ), 'sIwFcU1pql5a3LdZGxsRKi9JfTL' => array( .24, .35 ), 'sO2coXOiWWZL0sr6RsWTS3tu0J9' => array( .62, .28 ),
		'seuG9UslSFybML8C4enbrE6Hsyz' => array( .48, .33 ), 'tN3pTxkQoP96wtaEahYuRVdUWb2' => array( .54, .58 ), 'tTCBdAq08ONmOh56rBtuK4BFr5r' => array( .55, .60 ), 'tYuC9kUwqhpDQ3pv1kLMqyMF1Jw' => array( .88, .55 ),
		'taOYgqsAQz5nugWXw3KnS6VmJmx' => array( .48, .31 ), 'u5NWHVhZ6HWc1fXnqn82cMar5St' => array( .49, .44 ), 'uIpJPDNFoeX0TVml9smPrs9KUVx' => array( .51, .39 ), 'uOc2OpI5Js8481mL8G8XMJvZI8j' => array( .24, .61 ),
		'uqOuJ50EtTj7kkDIXP8LCg7G45D' => array( .47, .46 ), 'uuBYYlbfiYD7ny5VNj46NG14ykR' => array( .58, .20 ), 'v0NEB75SZjxY8GS3ho8WeEvjIT3' => array( .49, .47 ), 'v4u9FnSOpLEjPIAhbKClM45LJoJ' => array( .69, .45 ),
		'vLmHH8jAy8Jq8uBsLucd3592WGh' => array( .63, .70 ), 'vNPY4oCSUp7CxbHkKJNRx1fmCl0' => array( .24, .66 ), 'vamhMTvh9m9zFHDoR0v1nRtf6T4' => array( .76, .25 ), 'vb8ynrTs7xp7gaEIplf0zcjJZeh' => array( .40, .37 ),
		'w1oD1MzHjnBJc5snKupIQaSBLIh' => array( .60, .72 ), 'wDwQXLDUuiEaaiuWIDBpbqnwYGX' => array( .78, .32 ), 'wPkU44Zirk9RizHGyK54vpd13MT' => array( .54, .45 ), 'wXTaGcqX3jvdXSKCJAkl5jZyrKp' => array( .50, .32 ),
		'wdwcOBMkt3zmPQuEMxB3FUtMio2' => array( .50, .47 ), 'woYGBHERSMhIHqmkkRCbCXp81l4' => array( .46, .43 ), 'www52jvhbB0ppe9s0zxbf9EYox' => array( .57, .59 ), 'x4biAVdPVCghBlsVIzB6NmbghIz' => array( .54, .24 ),
		'xBwtP27cx8WfjHJVFkpuV6F1RES' => array( .63, .33 ), 'xQyGkQ8ICa4lgifGr3oZjkm3AJ2' => array( .37, .53 ), 'xS1JTVWuovzIem6tHXBtNBOptWz' => array( .55, .66 ), 'xSDoxv4pHvs4xZjvTb0Iqg1A6ro' => array( .66, .50 ),
		'xTZvY5qVsOKinCuYgx9GZ9opXiM' => array( .51, .13 ), 'xugEpZk9YQ0DIz1aFvH5HGkqpZK' => array( .61, .61 ), 'xwgBHC2FgoIrQitl8jZwXXdsR9u' => array( .63, .34 ), 'xwjVHxKKk2hb6CJX46U4Cv0Zq0a' => array( .51, .46 ),
		'y1LSnnLu4fPMHDEv0FbybDKtxWD' => array( .29, .39 ), 'y2DB71C4nyIdMrANijz8mzvQtk6' => array( .50, .14 ), 'yFuKvT4Vm3sKHdFY4eG6I4ldAnn' => array( .38, .16 ), 'yRutvYkM3OP8N9oqqfjSK1VC7fs' => array( .51, .43 ),
		'yf5I5VHllK4h5VdbxHfQ40RBTe8' => array( .50, .41 ), 'yhCHnkidQdR3lksbdyFxduRXFPK' => array( .60, .26 ), 'zIUigIht3f9osNGyleF6B3jBbl7' => array( .34, .35 ), 'zJMEtMRlWCjPvump8TPU8II3Mxy' => array( .57, .42 ),
		'zQ8AxTPiCiS5nnwXpwTBPBHSaa5' => array( .55, .45 ), 'zh6IdheEYinU4TPtorWsjx6qPQE' => array( .71, .34 ), 'zhoMwQofjgVec5Sin05hWECJtVQ' => array( .50, .69 ), 'zi2oYYNSSv7t44iSt5YrxHX9PYs' => array( .55, .29 ),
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
