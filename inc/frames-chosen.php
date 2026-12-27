<?php
/**
 * What was chosen by eye for the walls of films (inc/frames.php).
 *
 * `second`: another still at TMDB than the one at the top of the review. A film with two reviews has two scenes on a
 * wall, so its older review is here. And a review is here whose top is a photo, a drawing or the art of the poster, or
 * a picture of the trailer that is not in the film.
 * `points`: file name of a still => the point that has to stay in view, from the left
 * and from the top, 0 to 1. A still that is not here uses inc/oscar-calls-focus.php.
 * `tours`: the films that light up one after the other on the page of a critic, for the
 * order by score and for the order by director. The first one is there when the page opens.
 *
 * @package Lunara_Film
 */

return array(
	'second' => array(
		30264 => '/kMtUDuZnHDjiXtusgoDKL581wpq.jpg', // Bugonia
		30267 => '/8Vko5ERMFuK3n8fYfq4OgcMuri9.jpg', // Eddington
		33121 => '/a5KeW0xYrK6Vmf25fr2aI9uMVQO.jpg', // A.I. Artificial Intelligence
		// From here on films with one review.
		29429 => '/iBO0plSXxdLNsND9HSjoTIWrXXp.jpg', // The Drama
		103735 => '/7TChBpyPBXcX8hH0b9s6TFYBGhI.jpg', // Misty Green
		100091 => '/oxUx25drnvvxT7UpoihxYWCUlxW.jpg', // Guardians of the Galaxy
		100106 => '/lnRBzJMLt5gF6ayHQyuZoEreYuZ.jpg', // Ant-Man
		100168 => '/7AhxYx7FzvRsztIBi9S636vJcBp.jpg', // Babylon
		30268 => '/bS4xMbASLGh8LdhtWWhHYT3SFLU.jpg', // F1
		103064 => '/vfxDfXlu4Oe6CuGYALtURZvBJ7c.jpg', // Resident Evil
		103867 => '/8nFVTRLFHuAojivUuAIGIXanASx.jpg', // Clayface
		27754 => '/kFLNpc0Ua5ajE10FUDrJgpASBoQ.jpg', // Return to Silent Hill
		30351 => '/zgIIVmUoJr5zn0oPq2DoQYnGJQG.jpg', // 28 Years Later: The Bone Temple
		100165 => '/g0xaEzy1UZTq4YJHP5QpTW3l3Sq.jpg', // All Quiet on the Western Front (2022)
		100144 => '/woqprFhGNCWLovKMEvwo1yLEq03.jpg', // The Holdovers
		99921 => '/pDRtWsvGuZuhEN9kJ8CF6LNOHKP.jpg', // Batman Begins
		100036 => '/m7wJhJ0jmmBKBg43hQVEIUXc8QH.jpg', // Being John Malkovich
		100137 => '/2Hi0jLOzDHMek1uZH3SgsLDfjEh.jpg', // Spider-Man: No Way Home
		100081 => '/gdUVg9jcPcgYmMCkz385wDOXXi0.jpg', // No Country for Old Men
		30266 => '/3TR1K9eWbHa34hCqViyNm6oc7DV.jpg', // Die, My Love
		100094 => '/lsQco8hSdbfun2ZbF2muTPcGJtw.jpg', // A Quiet Place Part II
	),
	'points' => array(
		'vfxDfXlu4Oe6CuGYALtURZvBJ7c' => array( .46, .38 ), '1EU73uEg26IOHStWXal8hOevfcL' => array( .48, .40 ), '1J9pj4uMCcd2SoBJqhHYn8ESc68' => array( .51, .31 ), '1RTn8Ln7noDqB7UuNIjo5b5HCXT' => array( .68, .55 ),
		'iBO0plSXxdLNsND9HSjoTIWrXXp' => array( .44, .40 ), '1pjMhcDSlWT7hYzxB38wwlp7Wc6' => array( .65, .52 ), '1qJq3rydLtzi3opdKaw64lklzO6' => array( .55, .45 ), '1uRyyFpvQmy4qp34F2krhdsiMLX' => array( .28, .35 ),
		'1wva7t27fth9LmShEGwjwxXrCDM' => array( .66, .50 ), '1x2gxlZEgC2lNcBFEM2CwCuY8UK' => array( .36, .30 ), '21yfV963Ar7aD6I0ktKBxLNtz3Q' => array( .42, .50 ), '2L8U8rUyWeFTb6n1egTNeJsEsvj' => array( .74, .36 ),
		'2X11KuZOTENZ06Y1AZy6zhi4txL' => array( .62, .24 ), '2gZySinzbB7jiHkDfFCUCZa6rSB' => array( .76, .30 ), '2x7X6lfIlYyQQUrrGiuzpHoXoQ8' => array( .34, .30 ), '319byOAmqqGiQtTreuAw1Nterpy' => array( .46, .39 ),
		'3EJ7lQ9VOnvFLv2KrJOtlGA3uzT' => array( .45, .60 ), '3T6xtAcb60SmyVAja6aoZAccSR6' => array( .64, .30 ), '3VAMRmDUSvDfIRpSy4SIUIG6caf' => array( .72, .50 ), '3pDfu71mrzSuFYyIfnKEjt8z4BC' => array( .58, .48 ),
		'4CQOPQJh1X1Lm1y8t4PxnBNUA8k' => array( .57, .50 ), '4E5RVsSUG1A4Adwbqupu5w6kofZ' => array( .67, .27 ), '4EJm49dzPr4GUYi4nvpueeT0zmq' => array( .66, .38 ), '4F9vrCLgqyzPA0WzE0sCbEtbAcF' => array( .62, .80 ),
		'4GWV6Q5PYKubBavmE3KNrnbT2R1' => array( .20, .35 ), '4L9E7F3Jj0C3VXKxCMXkrqcMJF7' => array( .50, .49 ), '4N2FuCTuqH3h4dw9XPFtsnDPSz7' => array( .57, .48 ), '4NybrtAXRtJd2h83fOTPGftz3LI' => array( .53, .45 ),
		'4XPNNt0zfZKBqxxVWaQALd57UHl' => array( .63, .34 ), '5EOCGqV2GyLJC4cDFpEA93lnKh1' => array( .28, .25 ), '5JoudcuqrJ5YosIHGRfn842YKoC' => array( .64, .44 ), '5OpwpwAtayMBOkWYr0E3NWIC42f' => array( .33, .25 ),
		'5Pan7YhlirewiRShftgZ88T1ljs' => array( .60, .25 ), '5ZNzWllcMQw7ah0jIEkAhxHNQHl' => array( .60, .45 ), '5ZqISFDFw8YWOAVdgcvJ0SPus8P' => array( .60, .35 ), '5jMEed2B7jhEHpiRodEhDAPK04n' => array( .55, .42 ),
		'5mk3tEIWlnEhjIAJUGsdkB97zhp' => array( .49, .35 ), '5owBW3eTuUxcOmqDDSV0lUMQd7N' => array( .45, .30 ), '5qctiaLpHmFYQ5otwg6314kwCTx' => array( .52, .40 ), '63Vs72cyzoDqH5uUCid5NyjTGcT' => array( .45, .35 ),
		'63lXRzmFrLUjGP7LcyThifHY1dm' => array( .65, .25 ), '6NL1YrLlrlEnRRmZ43OT5YLR8zp' => array( .80, .56 ), '6VJ9Xn309Wav8jWP9SZ5O5OuzQM' => array( .76, .42 ), 'pDRtWsvGuZuhEN9kJ8CF6LNOHKP' => array( .50, .42 ),
		'6vvt0ghvrrzEB8Z1BLvmHOWUdxw' => array( .39, .21 ), '6y12VQe51nAbDmu670oFnn7vAiL' => array( .50, .50 ), 'm7wJhJ0jmmBKBg43hQVEIUXc8QH' => array( .55, .42 ), '74h48KPfPXcNFwmIGkGJTeMmwHq' => array( .51, .45 ),
		'7U8EvrqZDPxafnucxWAttMaFYbc' => array( .47, .55 ), '7afPprGYTKItB18o52E3crJa43I' => array( .50, .38 ), '7iE6YpOuvTUpC4mLxYzYpJExTnh' => array( .83, .52 ), '7xKplzEIBUQFcTjDj5jL74yZjrl' => array( .51, .27 ),
		'8Vko5ERMFuK3n8fYfq4OgcMuri9' => array( .26, .36 ), '8WO0ADUIGJz4t1dxnnkRwr2uf6a' => array( .77, .30 ), 'bS4xMbASLGh8LdhtWWhHYT3SFLU' => array( .49, .68 ), '8dJ7eGGYgzRWv0AcCZYxCenhtQ3' => array( .47, .42 ),
		'8krEeO6wxtsCWvpGqtL8xKl4r7b' => array( .58, .41 ), '8rXXbS8JfeJykGS8w1jRzYVGcLp' => array( .78, .35 ), '8rl84JlwefXGfZ7I4Xa3TUBrj6a' => array( .50, .60 ), '94StdvZvd7UMR3MqPiBzJjT5j2O' => array( .53, .28 ),
		'9Af18iD8SBYGEm8U2pHOx8SKmZO' => array( .51, .52 ), '9AwqJ5dkYn0aLwkzOonEe2zuzye' => array( .50, .40 ), '9NNANDW2EjoQxLY0ZnN8eHTBCGZ' => array( .46, .48 ), '9qzAKt3q3dEAnmG93Bkk3Y5vPH8' => array( .33, .38 ),
		'9t6drsYN58jO9ZSRu8Gs5f2XgzQ' => array( .62, .44 ), 'A3SFGbU7HVnqn176Fg3PDYgj9c6' => array( .42, .42 ), 'AdbS7ehQVWuEaRj1mPMkJ1Mk9gx' => array( .52, .48 ), 'AeIfUfcKOc09WnSfPS5ic7T6Pny' => array( .34, .45 ),
		'Aq8U2klnbzw0zvD6PhbyZmd1vEF' => array( .48, .30 ), 'AspabkneKKMVi7garoT6xKi0oaD' => array( .62, .55 ), 'ElHy9zq2OubLgZRoAekUVcyCZ2' => array( .48, .30 ), 'GOwNU7Z9G3ORjNxdZnURfuIGS6' => array( .62, .75 ),
		'KZYPIbm4MpPTpdXg73V2MJ0E1y' => array( .71, .40 ), '2Hi0jLOzDHMek1uZH3SgsLDfjEh' => array( .40, .38 ), 'Z0u6taw8aT2gnBDYS6jRjSn6Nv' => array( .65, .21 ), 'a5KeW0xYrK6Vmf25fr2aI9uMVQO' => array( .54, .42 ),
		'aJVqMxVekxrKTf5uov2HzNfLQa7' => array( .50, .38 ), 'aXu6Ue69PVwqV2iRzX0lgMrNRRJ' => array( .30, .32 ), 'al0aXl47cWkf4jnKuPiEZtjWT8j' => array( .50, .55 ), 'anZAqqI0rR8mBNk7RN53RojmkV' => array( .64, .36 ),
		'b0A6RJi889Mh4JGcRJV6cTAoTGg' => array( .42, .38 ), 'b6JLeVKNeDEbJBaJik22yio4q8n' => array( .44, .52 ), 'blDh1uFq7gHamoQhv6M0fnr3Gut' => array( .51, .50 ), 'bp5spmuSz7lWWyWgF6aV3kTN8So' => array( .54, .39 ),
		'bta7CLVazelzOTryZvipxU02ilV' => array( .50, .28 ), 'bzdLHpz2QaPsi3LXyB8WxDvzVjS' => array( .28, .30 ), 'c3T1Ux7eZeZ4XLJ5hq3kSM6JI99' => array( .53, .55 ), 'cEH8LafBTXejtpLtzSCklGQCzq8' => array( .25, .53 ),
		'cMZI5VrSv4L8ioHApQLqUkNS99o' => array( .53, .22 ), 'cewy2MrgpiWuJioJCDImUkwj8mK' => array( .32, .50 ), 'ckVlt79HSfP8rKSAaJ2NRokfhlz' => array( .30, .48 ), 'clfVHVLNzs7wxocHNjSxeBZYjwh' => array( .70, .55 ),
		'd5MRqVc6BvzKgsrhSQGgaY7gWWk' => array( .67, .35 ), '3TR1K9eWbHa34hCqViyNm6oc7DV' => array( .46, .32 ), 'dFPkV0BpEiBf3NPWNlYZFfmIn2' => array( .50, .50 ), 'dKA2VRJFVv9BGsrRtYQnpryPKQd' => array( .45, .42 ),
		'dWWAWZ3cSLByRkZqp0YSgX19BLs' => array( .66, .58 ), 'diOZbaDnB2CIilwd0527AB1qMvW' => array( .50, .42 ), 'eLpQpZASivsflASdq1gvfdh8uN3' => array( .71, .40 ), 'edWQ1qghZqBJhyHX1182Eoh6ITr' => array( .44, .45 ),
		'edkqHFSucjxSzA7nyJbGVPLLQns' => array( .50, .76 ), 'f9SoRyh5M7Scjy5LS2dG8Jc6ZK6' => array( .57, .60 ), 'fBI3coeX5Zu5BxUfgyy0qlTfQ0c' => array( .55, .62 ), 'fCuVVVoU3vU3ereCCwfvQgRGaqN' => array( .47, .38 ),
		'fHVNhq6MNLLgfdnMMmgnfSHdfrT' => array( .60, .38 ), 'fPfDB0IHOqvmKIzFP9CA51OOS1N' => array( .51, .50 ), 'fldOfqrhMMYLUhnopTpFZkU46tW' => array( .46, .45 ), 'fuz1ISynmrfZZGNjzPN5b9w4D82' => array( .53, .45 ),
		'g1Lg6diroyAlC0YDyZuSzC4MZB9' => array( .35, .45 ), 'g54JQO79dxiYnmJc9L8M4sR68zm' => array( .50, .50 ), 'gAu2xrwDjUQNARWIqHc2VESTACc' => array( .58, .32 ), 'gJWp8zxp9xjS11J6yOhF0C6WP7N' => array( .60, .39 ),
		'gMC4KIdHsj37w3kPI7mRUJLC57Q' => array( .50, .32 ), 'gR977TmPdsyZEHrMwhOXEY1fJ9r' => array( .55, .42 ), 'gccL2a4QTFX0ILQJDtoph7dOWI2' => array( .30, .72 ), 'giX6RYJdegaCJoHJHHVb9OdBXo1' => array( .40, .38 ),
		'gvdAhwFIojSywos0Qd6J080ogPM' => array( .50, .35 ), 'hAZHFoGGbX4Vi5mXE0Sv2lMrQLM' => array( .60, .50 ), 'hGujmqWjh6Z1L1vr72j5i76AnaF' => array( .48, .39 ), 'zgIIVmUoJr5zn0oPq2DoQYnGJQG' => array( .50, .47 ),
		'hL8EkP3U095QLKW56iYwO3zJzMa' => array( .48, .50 ), 'hmZnqijPaaACjenDkrbWcCmcADI' => array( .51, .40 ), 'hnzJ4tNnVuEwM1EYXNzWURCfVCv' => array( .47, .30 ), 'huocnMsdnEIwCmk8UpltSvaNFpS' => array( .51, .24 ),
		'hwSNOOACfmHQNVoTOVTY1JKt00V' => array( .57, .45 ), 'i41m2x88wpACCDh9WpsPd6tDR6B' => array( .76, .50 ), 'g0xaEzy1UZTq4YJHP5QpTW3l3Sq' => array( .48, .60 ), 'iN9N6Y83frN3wb0tveCJ8r6lwzJ' => array( .57, .38 ),
		'iPgaSY0fONCQu2HngdOGgxQ6DmI' => array( .32, .35 ), 'ibEJq5Vm2LFihggTuJ90orMgTJR' => array( .80, .30 ), 'ihNVSefXUdOwCXiKysidLxntQrl' => array( .50, .38 ), 'ivYiQIDtIukx69Pz4YCtPqI3oGD' => array( .54, .45 ),
		'iw6M4mMviJjlultNRomF121ryt2' => array( .42, .45 ), 'jB5zHG1eHh0OC1S61itXNApZlLD' => array( .51, .56 ), 'jJGML1YYTMfEEfaOKSeBgPRI56H' => array( .55, .51 ), 'jNQkck0bRJrqkiwiOhxw7LNErSi' => array( .57, .35 ),
		'jXZm8kT2mF6muGI0olciS0tJrsB' => array( .74, .55 ), 'jYHjBMO8EMFGDwjBgg3XqjIatBA' => array( .52, .50 ), 'jZgDNmChJX7hVIj0Ow9jO0YwiOw' => array( .47, .45 ), 'jar44Lxwhhqu7wNA12AEOgvKsKR' => array( .50, .28 ),
		'jkxWQqWGyQ0qKNFGYk1IXaA8Ev9' => array( .41, .35 ), 'kE8YLIUTsp5G7ABOIl14a5VsXuu' => array( .51, .50 ), 'kEaTBHjzpI86pJyzqPgMA1zdNN1' => array( .38, .45 ), 'kEhU2sinqjqwsYBhbO9gb2jryFV' => array( .63, .32 ),
		'kLHxPCPjd3mzACKl144U7LtSFlS' => array( .46, .35 ), 'kMtUDuZnHDjiXtusgoDKL581wpq' => array( .48, .42 ), 'kRCKerLPimryXfONTARNlkBZcK7' => array( .24, .45 ), 'kYB4Le7xjOckmiMGgroElQTZiwY' => array( .72, .38 ),
		'kZer1L5ZJ56wqmXsXw33oZHANSQ' => array( .56, .38 ), 'kg7DV23DIDsYFf7ly5ueE5FRKOA' => array( .48, .38 ), 'kmLssINCNdXnIDjWkBsk6LUNSbe' => array( .50, .27 ), 'kvT8CNRX6kFl7pIW7AEp4UTJE2k' => array( .47, .55 ),
		'l7YISsScUdvsyHoLlM7x4PIqbiA' => array( .36, .40 ), 'l8f6NR45bD3egCtTSzNQDc2K8Zc' => array( .50, .45 ), 'lI8L36rpazvNW5XG1268IDN1if7' => array( .51, .52 ), 'lJiJ1bhcsNwVXdJb0yNJj6eRCBp' => array( .55, .62 ),
		'likwkrUBFaCe5TXsL0kwAjnhwZv' => array( .58, .60 ), 'lxogSy4mMRbGnihsMlYmy8hudut' => array( .48, .45 ), 'lyMFxOlam1JWUDGPF7LFGsbkXao' => array( .73, .30 ), 'm70s3s1BNV5BwUizoCoZzsa2AfH' => array( .47, .32 ),
		'mBE9GdUOjYtJYphyFbdUyvngcGh' => array( .51, .56 ), 'mDPBszi9DDyhQh5Od7kq77IP76b' => array( .49, .45 ), 'mJDCrEFKHUqoZe4xyI8CE47pw7P' => array( .50, .40 ), 'mRRFX4LHJTEEnIfYI7dMCRvAdD3' => array( .46, .57 ),
		'mRhxzu3RUtpjxBLcoUUSzEsam2n' => array( .35, .51 ), 'mVjkQx4lUgoJYcXObFUjd3nstJp' => array( .49, .50 ), 'maggJZMvwRoxm1nwyOVB5z5kuXu' => array( .68, .50 ), 'miayZ4OPpHgPATEqnWoLAvEKmxn' => array( .49, .20 ),
		'mjVIlewPMlmTR6PCggsasmaMcac' => array( .34, .55 ), 'moBMnKXein5JHjDR5wEwRhanZUK' => array( .53, .56 ), 'mt8ZAPiDKgONbfqlclMGtlk5Pnt' => array( .58, .35 ), 'gdUVg9jcPcgYmMCkz385wDOXXi0' => array( .54, .36 ),
		'nU7902hYUFmp8lGZV21FciLCX6E' => array( .57, .40 ), 'nbtaQuK9DKNwQLQmEndjusz3cqu' => array( .49, .38 ), 'nogFh7eQFbBm0wTr9bb6YlnNoiI' => array( .23, .22 ), 'o5zvZFVlAsHjv2yXaCMc6AySP7b' => array( .67, .30 ),
		'7AhxYx7FzvRsztIBi9S636vJcBp' => array( .51, .36 ), 'oIhozKcFVBtEeeZDpbwcxKEd06I' => array( .51, .42 ), 'oJiUsbIAK9PGHTH0mfjecYfwwYC' => array( .57, .35 ), 'oNnUDe2Qfhey4zcP4DZaROh0KXs' => array( .52, .38 ),
		'lsQco8hSdbfun2ZbF2muTPcGJtw' => array( .50, .45 ), 'oZIXTk9bLk2TzuVddJzl8kKGgeJ' => array( .62, .65 ), 'onCk7CD5i0DtZvrmG67Buk2yjjl' => array( .59, .59 ), 'onNoxi7qcADqdSj1UhugKs67lZf' => array( .61, .35 ),
		'opH1xkjH3I7U8UXFPKC6NYTCJXB' => array( .50, .42 ), 'p9V8ygnaFlNVnlfJh2oOvdYfTBF' => array( .50, .45 ), 'pB8JtF0uedGERBV4FcPaKU5gh8u' => array( .51, .35 ), 'pMlCbasyAqBLV18CLEkDm07VKtn' => array( .51, .35 ),
		'pRMe2ZnH6ifrlJzity0lWyIGI3c' => array( .40, .76 ), 'woqprFhGNCWLovKMEvwo1yLEq03' => array( .63, .42 ), 'pYgj8e2Y6RufnSyOA6OnzmxFXxZ' => array( .49, .52 ), 'pfAqGSpI8xRzaAkfc1E2E08qshN' => array( .57, .24 ),
		'pu6twJJq87vzYvtu0OftcN0AkNU' => array( .73, .35 ), 'pwt9P8messp0b1ezCfyRPXMfTdv' => array( .55, .42 ), 'qKWDHofjMHPSEOTLaixkC9ZmjTT' => array( .50, .32 ), 'qMMFVtvV0ESEZUxHpnoZgDERAI5' => array( .57, .42 ),
		'qVgZu5BTx6pu4owCvVOm4zjTfOi' => array( .72, .49 ), 'qXJ1y4TamhUhWYcB8enposKcjZJ' => array( .76, .40 ), 'qactALW5v4lpgxzYn2fow0aNIrX' => array( .51, .40 ), 'qmB2fZAslmmA2mMFuhkY9oKEevu' => array( .36, .55 ),
		'qzmyCVcjbKamirdigAF0b7QtGz4' => array( .63, .36 ), 'rGMyjQm1c8M2tBnTCiAMyhezI7k' => array( .45, .60 ), 'rGPa3Xw3hLT3MF7uUAHcF6VMYqf' => array( .50, .62 ), 'rOjEhPgIe6pNYgQ12Lnwl1HXD2y' => array( .50, .45 ),
		'rQM0Cvdo4M21TA8vXb7V6xuABSR' => array( .54, .35 ), 'rTRgEAib4t4bUerBRhTizOIpnYr' => array( .49, .35 ), 'rVnyAnoVoHGQPzFHONX2SSTNMHk' => array( .62, .38 ), 'rYIySejPHVlRKhcXCL75Omhwkag' => array( .24, .40 ),
		'rgWkU4I2QVsKFQuwO27VDFlfjrs' => array( .57, .39 ), 'rwwkWkmecrH9glp5XJGZx3nPLhW' => array( .70, .36 ), 's1HqVENoweZaNCdPIk1c0aWR7Mv' => array( .55, .42 ), 's6ly8laenkHWlIBRkLSfIuEMLC6' => array( .59, .49 ),
		'sDClXq6niPCHY2I6wwbYw2FZUU2' => array( .70, .25 ), 'sKTodPyxKF5FPg1GUjjITXqyR6Z' => array( .53, .50 ), 'sSH9kErQrgEfjyK0s7Tchk9GOWu' => array( .38, .40 ), 'sdbC2Cixv3eAoA7gnvgzicPXRcq' => array( .46, .37 ),
		'skRUDH9gxZ7H9p2X27Fx4AoYpN8' => array( .55, .38 ), 'slO7Al4hnKAirNJqeTHaLhpVF1K' => array( .81, .32 ), 'squgFLOU4c8RpDCvblq5LOaw8Lz' => array( .25, .35 ), 'tCWHYJQi70r6W9dxXfT6n8wV6Ib' => array( .70, .62 ),
		'tTfnd2VrlaZJSBD9HUbtSF3CqPJ' => array( .58, .38 ), '8nFVTRLFHuAojivUuAIGIXanASx' => array( .41, .50 ), 'tYuC9kUwqhpDQ3pv1kLMqyMF1Jw' => array( .73, .57 ), 'ta7D0xKKfuzpHSipIMbTGmxVzgs' => array( .55, .45 ),
		'tiMJwzpM88SF8LAZyXI8SCH3yCz' => array( .55, .33 ), 'tifJ2lojgdZLOqVd6UZvN8vUTJ8' => array( .60, .60 ), 'u06CvDyGBqaziuC3XXhr6vU4J0W' => array( .46, .50 ), 'u6K5v3hrIInfYzWptg7kuIrlLYz' => array( .50, .45 ),
		'uA8sljGNhlKupcx7RsneQWeluX7' => array( .49, .45 ), 'uF5ArcHJZeXTh4qqAE08iRv0r57' => array( .39, .32 ), 'uRm7YFnMrVWtJ9b17an7HYATSuU' => array( .40, .40 ), 'uctRzAU91F17MFvfpYP5PsDKxq8' => array( .51, .35 ),
		'ufvyNcEn9JFx1k6cD6tLKJGG1PI' => array( .51, .53 ), 'uhFMK162GTKm8zpIlr6S5GY2u7o' => array( .22, .50 ), 'urSCOo8DxjOmIBJj1haYoxrAmWs' => array( .61, .40 ), 'usvFz2ustlYcVRbs2PguxlFplbu' => array( .80, .51 ),
		'kFLNpc0Ua5ajE10FUDrJgpASBoQ' => array( .49, .62 ), 'v8H2nAJnqUnmPJRrQInNYpXMzOL' => array( .84, .55 ), 'vDMZNibWPKN4IewqZX2VfzmAeXy' => array( .52, .40 ), 'vFuBIr3zHFaO3amAouIVUaRrtey' => array( .78, .42 ),
		'vIdV3EgPeA76yon6QGLRVAGeSBh' => array( .36, .32 ), 'vW4UjPmMCUaFd6hC5ZrGb9mVS7h' => array( .48, .42 ), '7TChBpyPBXcX8hH0b9s6TFYBGhI' => array( .50, .37 ), 'oxUx25drnvvxT7UpoihxYWCUlxW' => array( .42, .30 ),
		'w3C75dQUuGfozmRztIRExA54Vum' => array( .50, .45 ), 'w9G2I4WywoJumLwyTFqOTg1C1Bn' => array( .50, .32 ), 'wRWFZtVMqzIt7nfsksV1DGS9ofX' => array( .55, .40 ), 'wSSx6VbTdgiH54huHdlF2JTYrJM' => array( .51, .42 ),
		'wWjTqbbk7C28e9jWknQUrX5qiQb' => array( .35, .30 ), 'wXTaGcqX3jvdXSKCJAkl5jZyrKp' => array( .50, .32 ), 'wYmRasFPNTlr57Pyk1I0hAWdhQq' => array( .50, .48 ), 'wjyfimg1kyvpPxtHmfo723gnNdu' => array( .45, .45 ),
		'wmyNyzLUeolbp3XAz0UD4RFS5a4' => array( .55, .50 ), 'wnvqaRxVDbjJzzJXoY9DvFT4OuB' => array( .33, .38 ), 'woYGBHERSMhIHqmkkRCbCXp81l4' => array( .46, .43 ), 'wsbXi0DTYc0rQqF8zA0x8FB06Xh' => array( .39, .40 ),
		'x3FRUEtFBqcbVx3NbvozR4szgEC' => array( .71, .33 ), 'xNZcJHhDB1S9bpfMgwWZdXHSYT9' => array( .28, .40 ), 'lnRBzJMLt5gF6ayHQyuZoEreYuZ' => array( .50, .50 ), 'xbc03ZSzzqDnji9q5Xu4dBQWyYb' => array( .74, .38 ),
		'xevRRcO6bW5dzinwkcbpcOAFWF5' => array( .50, .28 ), 'xiy0SUx2PV0PNs3QLG7q7b6jZFN' => array( .58, .35 ), 'xjMsTDlbWxMQBQiMO7CPnJvP8Tn' => array( .50, .43 ), 'xrEbvlJepnCV35H8BDNX8aOUjoF' => array( .49, .48 ),
		'xs7b0OWJ9EzF0pQIzK9sL9EVK4E' => array( .47, .26 ), 'yCnxB2k1dNmeQhBPZMTAq8bmsXL' => array( .51, .46 ), 'yiCfbFgAQpT0PWqdLJTggikMMOX' => array( .51, .52 ), 'yqoqnJd4hEP04Hk6Iob0bvG7jTo' => array( .39, .32 ),
		'yssF4u9G6tOtfswgZOsqXCop9sP' => array( .60, .36 ), 'zQNo3SwAoPPlpmqWpJaG2hCiqbi' => array( .39, .26 ), 'zpkUscxB4Is9HMbrSkCoWHRIGOw' => array( .70, .32 ), 'zyHVjaLxEMv8IJ7Wq1K34nunFXH' => array( .44, .40 ),
		'monkeybackdrop' => array( .56, .47 ), 'Toy-Story-5' => array( .56, .51 ), 'backrooms-backdrop' => array( .58, .28 ), // Own uploads.
		// Films of the search without a review, and 2 reviews (Collateral, The Apartment).
		'mLi9aXTBFjQoZO773BJxZth1nnw' => array( .54, .35 ), 'uXyGtN3X6gzNszsaHOPY2FAkPhZ' => array( .51, .34 ), 'jAlLbdHbQyxzHw3kblvctfIFXT5' => array( .50, .29 ), 'dFf10sj8wki84F10gkOy2BfCy9L' => array( .55, .40 ),
		'qSSVrHkTBctzkuvECwAVlw6Hv2q' => array( .46, .42 ), 'weXCQIBHUjEpHmBFjOBpq74mz4Q' => array( .58, .42 ), 'ddeRA3TxzW7bFiBwaJIy8Guji1e' => array( .42, .66 ), 'g11nKgir3nIhlG2gIDWIvJeR4fz' => array( .61, .40 ),
		'3K2dQjmzi4Nm1NUSKhcNjVTElHV' => array( .76, .58 ), 'xNXG5rnhf7NevzNMB2lRDQAvgXT' => array( .50, .42 ), 'gksXmzJQoUtrOR7zIHxDwQLPC4L' => array( .40, .34 ), '1RxpYRWbm2YSKGy1pVBAgehWiGZ' => array( .49, .42 ),
		'gjv0KHV8ma1XK2KogCLohWmlG2P' => array( .78, .40 ), 'dqfwjKS5sOWzJcF7BXxS868V8EI' => array( .49, .42 ), 'mGv50B0btwT6uW4PnXjujMIoNij' => array( .47, .50 ), 'eqfjDHmCIqvo799Nr1sAgQfNG55' => array( .53, .40 ),
		's9Go6t2JgNMAHNizq2zhm3oqSeU' => array( .45, .66 ), 'sARGXcSdC1nbjegY6aGk0eujfRP' => array( .60, .33 ), 'dJkZyYpYWo0AkLMi9SiUwIixCKd' => array( .51, .42 ), 'kweebK4uPGxduCHbKTn3YdK8uJH' => array( .53, .30 ),
		'aSnwizTCKy9pl3PuUTQM8MeDFB4' => array( .60, .42 ), 'jeYMf59DQxn2p5blurX8NABZ0Ci' => array( .50, .38 ), 'eFTyrhoLUQinahhKu36r1HI49Xr' => array( .42, .36 ), 'qR2i3xDfIFew4qcxSCpXHmMuDgR' => array( .57, .50 ),
		'dtguYwXTesMUImK9fwSt0SQJxl2' => array( .59, .24 ), 'j2CJOFGJJFTcUbNY2C8I26uwVyd' => array( .58, .28 ), 'r73pJKDOaCGiubkdZBnFJZUXZnn' => array( .47, .40 ), 'xqxXtIngItVaXirc5Csp9Apk6ex' => array( .51, .33 ),
		'z7XwuSQ1sAnBcG1mjyryIwXSlL5' => array( .54, .33 ), 'h9jOgR4v7wkmHxywQbv7ldIdmew' => array( .58, .46 ), 'pmWOkoeF0tyRIxt3X5A9tYv8XgA' => array( .52, .42 ), 'iiTPN7Ru8CFC30wZqjdHuKfnr9B' => array( .63, .40 ),
		'9wxGbzRzgMOZvGlYMBYGf6cMDUR' => array( .52, .46 ), 'bRn2ATb4gzCs5a4bLvLQhl0UUz6' => array( .49, .28 ), 'crKA6WzkjWhvGdzvonRnGr1ZFv8' => array( .45, .32 ), '7O7m1FlTYloLIsBS6AO0g5KOGco' => array( .55, .50 ),
		'upkMxCHS22p9jKhoacaZ5J9jQcW' => array( .49, .28 ), 'hdiZrzQQP3Vln8NJSNlVBlrfK3T' => array( .70, .32 ), 'lgv7pWxPhVrapUURnnl8eXtBfLe' => array( .53, .38 ), 'bBISl1GiVdk8dWlCutICcq68Ux9' => array( .50, .42 ),
		'mj49CIBG80FY5KS2hF16g4v7wqr' => array( .46, .48 ), 'lzB7ehFA3XQH1rD4kCE2aziAzFO' => array( .46, .55 ), 'gNjBBkoBHwvKJijC2ThACzTPzmS' => array( .46, .38 ), 'bpeBboBftGd2T1DzE3ZZLfVQjxq' => array( .49, .30 ),
		'10Ufi8ZYNCRANDNukU0r2j2kZgR' => array( .54, .42 ), 'llSPqAVRBLn4RDLcB9cYyexbuQX' => array( .42, .36 ), 'eBqr8DdOxlgWdMlXZZg32P13Hrx' => array( .54, .38 ), 'biqGOQfNbhdrzQETveTrMTeTwoN' => array( .50, .40 ),
		'gxNVpK5veZERXc0t8HIlHv7Iteu' => array( .42, .40 ),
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
