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
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// The 99th Academy Awards.
	'Timothee-Chalamet-Dune-Part-Two'                   => array( .5, .42 ),
	'project-hail-mary-1-header-1116908'                => array( .37, .42 ),
	'ChrisNolandirector'                                => array( .51, .26 ),
	'new-full-trailer-chris-nolans-the-odyssey'         => array( .35, .34 ),
	'IMG_8123'                                          => array( .47, .45 ), // Pedro Pascal.
	'The-Odyssey'                                       => array( .09, .25 ), // Anne Hathaway, at the edge of a group of 6.
	'pattinsontheoddysey'                               => array( .51, .33 ),
	'nolan-explains-the-odyssey-dialogue'               => array( .54, .42 ),
	'GettyImages-2284928449'                            => array( .43, .29 ), // The cast, with Christopher Nolan in the middle.
	'tYuC9kUwqhpDQ3pv1kLMqyMF1Jw'                       => array( .73, .5 ),
	'RMXG8myu1aGlNUsRjtxzmpdMK0'                        => array( .5, .38 ),
	'The-Odyssey-beach'                                 => array( .22, .45 ),
	'the-odyssey-gets-its-rating-format-videos'         => array( .47, .2 ),
	'GettyImages-2284724507'                            => array( .46, .24 ),
	'CT-07772CC_MSG'                                    => array( .44, .35 ),
	'the-odyssey-heads-for-200m-global-debut'           => array( .48, .15 ),
	'nolans-the-odyssey-gets-an-epic-poster'            => array( .5, .42 ),

	// The 98th.
	'bestpicture'                                       => array( .53, .22 ),
	'DIRECTING'                                         => array( .51, .42 ), // Paul Thomas Anderson. Leonardo DiCaprio is at the left.
	'Sinners_106'                                       => array( .5, .24 ),
	'JESSEBUCKLY_HAMNET'                                => array( .5, .44 ),
	'SeanPenn'                                          => array( .42, .4 ),
	'552609948_1337166411341556_739289365291174155_n'   => array( .53, .25 ), // Amy Madigan.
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
	'nAxGnGHOsfzufThz20zgmRwKur3'                       => array( .5, .25 ),  // Sinners.
	'8VyTWJrNEyV2MTWvniDVp0MpOAe'                       => array( .5, .42 ),  // Weapons.
);
