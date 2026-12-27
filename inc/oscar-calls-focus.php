<?php
/**
 * Where to look in the pictures of the Oscar predictions (5.13.0).
 *
 * Each picture was looked at by eye. The numbers are the place of the face, or of
 * what the picture is about: from the left and from the top, from 0 to 1. A phone
 * shows only a part of a wide picture, and without them it cuts to the wrong person.
 *
 * The key is the name of the file. A new picture on a call starts at the middle and
 * near the top. A point that an editor sets for the picture in Lunara Core wins.
 * A third value, true, is for a face that fills its picture. Over a whole screen it
 * would be too near, and the words would cover its mouth.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// The scale of the scores. Its words lie on the left third of a picture, and a small phone shows only the upper part: here the subject stands at the left, or low.
	'pRMe2ZnH6ifrlJzity0lWyIGI3c'                       => array( .44, .72 ), // 28 Years Later.
	'g0xaEzy1UZTq4YJHP5QpTW3l3Sq'                       => array( .5, .66 ),  // All Quiet on the Western Front.
	'gxNVpK5veZERXc0t8HIlHv7Iteu'                       => array( .42, .48 ), // The Apartment.
	'backrooms-backdrop'                                => array( .28, .42 ), // Backrooms.
	'mjVIlewPMlmTR6PCggsasmaMcac'                       => array( .35, .4 ),  // Black Panther.
	'fCuVVVoU3vU3ereCCwfvQgRGaqN'                       => array( .38, .35 ), // Blue Moon.
	'kEaTBHjzpI86pJyzqPgMA1zdNN1'                       => array( .25, .4 ),  // Captain America: The Winter Soldier.
	'8nFVTRLFHuAojivUuAIGIXanASx'                       => array( .41, .52 ), // Clayface.
	'lJiJ1bhcsNwVXdJb0yNJj6eRCBp'                       => array( .5, .62 ),  // Conclave.
	'iBO0plSXxdLNsND9HSjoTIWrXXp'                       => array( .43, .38 ), // The Drama.
	'A3SFGbU7HVnqn176Fg3PDYgj9c6'                       => array( .33, .42 ), // Dunkirk.
	'bS4xMbASLGh8LdhtWWhHYT3SFLU'                       => array( .55, .72 ), // F1.
	'GOwNU7Z9G3ORjNxdZnURfuIGS6'                        => array( .42, .72 ), // The Florida Project.
	'pu6twJJq87vzYvtu0OftcN0AkNU'                       => array( .42, .38 ), // Godzilla Minus One.
	'oxUx25drnvvxT7UpoihxYWCUlxW'                       => array( .45, .4 ),  // Guardians of the Galaxy.
	'4F9vrCLgqyzPA0WzE0sCbEtbAcF'                       => array( .58, .72 ), // A History of Violence.
	'7U8EvrqZDPxafnucxWAttMaFYbc'                       => array( .48, .58 ), // Inside Out 2.
	'tCWHYJQi70r6W9dxXfT6n8wV6Ib'                       => array( .68, .68 ), // It Was Just an Accident.
	'nogFh7eQFbBm0wTr9bb6YlnNoiI'                       => array( .28, .42 ), // Miami Vice.
	'ckVlt79HSfP8rKSAaJ2NRokfhlz'                       => array( .36, .55 ), // Michael Clayton.
	'3EJ7lQ9VOnvFLv2KrJOtlGA3uzT'                       => array( .42, .66 ), // Miller’s Crossing.
	'kvT8CNRX6kFl7pIW7AEp4UTJE2k'                       => array( .47, .68 ), // Phantom Thread.
	'kFLNpc0Ua5ajE10FUDrJgpASBoQ'                       => array( .5, .66 ),  // Return to Silent Hill.
	'f9SoRyh5M7Scjy5LS2dG8Jc6ZK6'                       => array( .44, .62 ), // Sentimental Value.
	'gccL2a4QTFX0ILQJDtoph7dOWI2'                       => array( .38, .6 ),  // A Simple Plan.
	'2Hi0jLOzDHMek1uZH3SgsLDfjEh'                       => array( .38, .28 ), // Spider-Man: No Way Home.
	'oZIXTk9bLk2TzuVddJzl8kKGgeJ'                       => array( .7, .78 ),  // The Super Mario Galaxy Movie.
	'likwkrUBFaCe5TXsL0kwAjnhwZv'                       => array( .52, .72 ), // Superman.
	'zyHVjaLxEMv8IJ7Wq1K34nunFXH'                       => array( .4, .42 ),  // Teenage Sex and Death at Camp Miasma.
	'uRm7YFnMrVWtJ9b17an7HYATSuU'                       => array( .38, .3 ),  // Tenet.
	'1wva7t27fth9LmShEGwjwxXrCDM'                       => array( .44, .42 ), // Thor: Ragnarok.
	'rGPa3Xw3hLT3MF7uUAHcF6VMYqf'                       => array( .6, .66 ),  // War of the Worlds.
	// The 99th Academy Awards.
	'second-trailer-dune-part-three'                    => array( .5, .3 ),
	'project-hail-mary-1-header-1116908'                => array( .37, .42 ),
	'ChrisNolandirector'                                => array( .51, .26 ),
	'new-full-trailer-chris-nolans-the-odyssey'         => array( .35, .34 ),
	'Behemoth'                                          => array( .47, .33 ), // Pedro Pascal.
	'the-odyssey-heads-for-200m-global-debut'           => array( .48, .15 ), // Anne Hathaway as Penelope.
	'robert-pattinson-antinous-the-odyssey'             => array( .51, .37 ),
	'christopher-nolan-says-cinema-isnt-dying-1'        => array( .25, .36 ), // Christopher Nolan, at the left of the camera.
	'GettyImages-2284928449'                            => array( .43, .29 ), // The cast, with Christopher Nolan in the middle.
	'The-Odyssey-beach'                                 => array( .22, .45 ),
	'jennifer-lame-editor-the-odyssey'                  => array( .5, .42, true ),
	'ludwig-goransson-the-odyssey-studio-a'             => array( .41, .24 ),
	'CT-07772CC_MSG'                                    => array( .44, .35 ),
	'CT-04168_MSGCROP'                                  => array( .47, .22 ),
	'odyssey-trailer-stirs-daddy-accent-debate-1'       => array( .53, .28 ),
	'nolans-the-odyssey-gets-an-epic-poster'            => array( .5, .42 ),
	'CT-54129_MSG'                                      => array( .46, .33 ), // Odysseus after 20 years.

	// The 98th.
	'bestpicture'                                       => array( .53, .22 ),
	'DIRECTING'                                         => array( .51, .42 ), // Paul Thomas Anderson. Leonardo DiCaprio is at the left.
	'Sinners_106'                                       => array( .5, .24 ),
	'JESSEBUCKLY_HAMNET'                                => array( .5, .44 ),
	'SeanPenn'                                          => array( .42, .4 ),
	'supportingactressweapons_amymadigan'               => array( .53, .2 ),
	'Ryan-Coogler-Sinners'                              => array( .66, .22 ),
	'ADAPTED-SCREENPLAY-PTA'                            => array( .53, .27 ),
	'autumnarkapaw'                                     => array( .79, .35 ), // At the right. Ryan Coogler is in the middle.
	'andyjurgensenonebattleafteranother'                => array( .52, .2 ),
	'Ludwig-Goranssonsinners'                           => array( .29, .3 ),

	// The wide pictures of the films, at TMDB and on their pages here.
	'iDiTY1wA35YWzTmXLTtqaxtN6tc'                       => array( .46, .32 ), // The Odyssey.
	'b3YTMlknqSqJVV7I45kIQNVzErs'                       => array( .54, .24 ), // Behemoth!
	'x8b8YeTtLk7uLgUQmxJzpwEU2Ux'                       => array( .4, .35 ),  // Project Hail Mary.
	'Ab0xvjvnZIbqKUItfX08jf1qH17'                       => array( .6, .25 ),  // Dune: Part Three.
	'73BClq9FOcrWrutnpiqhCNEWEwJ'                       => array( .48, .32 ), // Hamnet.
	'zpEWFNqoN8Qg1SzMMHmaGyOBTdW'                       => array( .53, .2 ),  // One Battle After Another.
	'8FbbcmwmpGd7brfiC7f7lWFNGdi'                       => array( .62, .4 ),  // Spotlight, on a link card of /oscars/.
	'nAxGnGHOsfzufThz20zgmRwKur3'                       => array( .5, .25 ),  // Sinners.
	'8VyTWJrNEyV2MTWvniDVp0MpOAe'                       => array( .5, .42 ),  // Weapons.
);
