<?php
/**
 * Where to look in a picture: the ones of the Oscar predictions (5.13.0), and the ones at the end of a review (5.20.0).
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

	// 5.20.0: the pictures at the end of the reviews, where the subject stands at one side.
	'nfISD7hILE6UYqXGT1cubcgsxUA'                       => array( .78, .35 ), // 45 Years.
	'wQyvrsNSTzFVEGgarZbFkFyIciy'                       => array( .74, .5 ),  // Airplane!
	'i28c1bKsnl1O0uqy6HeRWtioOXl'                       => array( .73, .2 ),  // American Animals.
	'2L8U8rUyWeFTb6n1egTNeJsEsvj'                       => array( .7, .25 ),  // The Apartment.
	'vxlJveSEcEtmkcruQa3wB01ucnm'                       => array( .7, .25 ),  // The Assistant.
	'dExUxMWt0UjS93waeCGYeDr1D7m'                       => array( .15, .35 ), // Asteroid City.
	'zcqdZcJJQjmL5cP2g5m7Akyu1Oh'                       => array( .3, .4 ),   // Away.
	'mUkYlB3Ofim9qjgdqKwumfuhabS'                       => array( .64, .4 ),  // The Ballad of Buster Scruggs.
	'k8azyHZ8T7bQeUh9GPnSfc5zA6'                        => array( .24, .15 ), // The Banshees of Inisherin.
	'6mGrtUiEUnCGJcu1WAxBiHbW9Li'                       => array( .74, .2 ),  // Batman Begins.
	'ze7GsNSv418o7pzqc9fb00LWWDk'                       => array( .66, .35 ), // The Battle of Algiers.
	'tOPAmt43qfUxguyuA2o1bsnU5hp'                       => array( .76, .25 ), // Black Bag.
	'klg7MfrCFaV6tuvtVxsoPxxWWF7'                       => array( .7, .25 ),  // BlacKkKlansman.
	'c9op9fkAugGQYN14mloccLpRkZ7'                       => array( .37, .25 ), // Boogie Nights.
	'cheDSO3mYmsAFQlRM91o7MK6Wcc'                       => array( .66, .4 ),  // Booksmart.
	'hrED8MSOn4xJP9Cpk7WomUcFKGI'                       => array( .72, .35 ), // Bride of Frankenstein.
	'9ecSkTBcbuYGwVgWy5WD7QhXPFQ'                       => array( .64, .45 ), // Candyman.
	'zoVeIgKzGJzpdG6Gwnr7iOYfIMU'                       => array( .74, .4 ),  // Cinema Paradiso.
	'tTx9LSJ6qRhs37UBWWongBrqeqP'                       => array( .74, .35 ), // Clayface.
	'xN88RKXxjPAcQsdBz6XavZ00PFh'                       => array( .7, .4 ),   // Columbus.
	'aOzTr5FxlS06ppd5a5KaqKwOPgx'                       => array( .28, .4 ),  // Contact.
	's7yfiwIshKQIT6M8ZcTnFKXHs8B'                       => array( .6, .3 ),   // The Conversation.
	'3TimUBrXMVblpnTsyg4HssGVbBv'                       => array( .68, .45 ), // Cube.
	'uXx9wjfJEzLlfqB8GW67SYBrhVT'                       => array( .84, .5 ),  // A Cure for Wellness.
	'clfVHVLNzs7wxocHNjSxeBZYjwh'                       => array( .7, .5 ),   // Darkman.
	'rixdSlXO2jSbZJCc6feXtpp0eT1'                       => array( .6, .4 ),   // The Death of Robin Hood.
	'9blNOmgTobqZGpt9A3JbG0mpMi3'                       => array( .26, .2 ),  // Death Wish.
	'8v9UL4hL4WDC58IrKb9bkBz0kIQ'                       => array( .86, .4 ),  // The Diving Bell and the Butterfly.
	'bkwPXxNFzYyRiPGrYnO8c0CJrgF'                       => array( .14, .4 ),  // Eddington.
	's9v1QZMVhwShQ7415jPhtfqzyjG'                       => array( .24, .25 ), // Eden Lake.
	'gDkePcszTeHCiYzaWdv59zkCk4H'                       => array( .17, .35 ), // Eephus.
	'rIgVB9OyryTxFnqjPU9ULMbQvR4'                       => array( .88, .42 ), // Emily the Criminal.
	'jXZm8kT2mF6muGI0olciS0tJrsB'                       => array( .74, .5 ),  // The Fantastic Four: First Steps.
	'g8G91vbvyUqnyFSlVruwiaZsUrn'                       => array( .72, .2 ),  // First Reformed.
	'kk3Z0sajmbO5U7CwijC1yxtgHj6'                       => array( .64, .55 ), // Frankenstein.
	'AsaW2VwcArvQmYjf2wsDjqWEn6f'                       => array( .66, .28 ), // The French Connection.
	'u0nAnvRdzAGgDYLyfIbAUBDOcpb'                       => array( .84, .35 ), // Fruitvale Station.
	'79SBe1bU30Dy6QPwJ2KQ3LTr1lr'                       => array( .64, .4 ),  // Funny Games.
	'qQfuqziVwjE1VVxSIALB3LkfIPI'                       => array( .84, .62 ), // The Graduate.
	'fLhiNfHBTC2bncrQM4bgXqJh2Hv'                       => array( .76, .3 ),  // Guardians of the Galaxy Vol. 3.
	'rfqUYH6gav0P2uwvSSwjahAwzwk'                       => array( .73, .4 ),  // Homecoming: A Film by Beyonce.
	'zZPFHZ1yj2YeTJ1BWCBsjSwNYRX'                       => array( .72, .3 ),  // Honey, I Shrunk the Kids.
	'8aQQ6VEcmCsiUMPRCymVSaNxA62'                       => array( .74, .15 ), // How to Make a Killing.
	'qfQ78ZKiouoM2yhAnfNblp9ijQE'                       => array( .72, .35 ), // The Hunt.
	'zSc6RbaR48rYzxCSmSNpzi1ZIOV'                       => array( .74, .25 ), // Hustle & Flow.
	'3yA0Zw7jeftK4F51PbnZyJOoNs2'                       => array( .74, .3 ),  // I Think You Should Leave with Tim Robinson (2019-).
	'v8H2nAJnqUnmPJRrQInNYpXMzOL'                       => array( .84, .45 ), // In the Mood for Love.
	'vFuBIr3zHFaO3amAouIVUaRrtey'                       => array( .76, .45 ), // Iron Lung.
	'yZq3kFveiDtfJpwQTgZwXBxs4aE'                       => array( .66, .45 ), // I’m Still Here.
	'i81949wTuXe4fsUSV9Yu0D9ezJ8'                       => array( .62, .25 ), // Jaws.
	'o7LzVmlOSYc3EspyVMC9bsTTARc'                       => array( .58, .3 ),  // Jurassic Park.
	'f9Atch0jlzcOT9RbF8UccqfNOpd'                       => array( .7, .25 ),  // The Killer.
	'lavWAUXVe7vHlKhZEGmfVLaVd4S'                       => array( .75, .45 ), // Knocked Up.
	'dbKwrFHB8wtRkqoIXuhBRhnucUZ'                       => array( .76, .4 ),  // The Last Temptation of Christ.
	'ycOp8gMtlfW7pDPL1YiejU1DVn4'                       => array( .7, .45 ),  // Leviathan.
	'6jRHaYJyje5RNS3L353udrPU3ME'                       => array( .7, .2 ),   // The Lost Daughter.
	'd5MRqVc6BvzKgsrhSQGgaY7gWWk'                       => array( .66, .3 ),  // The Man Who Wasn’t There.
	'fjk4eE8Ypke4YLv5A3ArDH4GzYH'                       => array( .72, .35 ), // Manchester by the Sea.
	'vhrUplx9zpNJaL6F6jfN11tW7q4'                       => array( .64, .25 ), // Materialists.
	'lbuYAwwTuqiWgpzlxMMPrYkUop4'                       => array( .7, .35 ),  // Moby Dick.
	'wBPxAlZF6ITQ6T5BMmVuVjeduTe'                       => array( .66, .2 ),  // Mr. & Mrs. Smith.
	'9ugGl7jpiIvKj3UTY331MKl4Bz4'                       => array( .74, .4 ),  // Nitram.
	'vuUDwAi9UgLyNN9xZLtKTaLQWnl'                       => array( .9, .8 ),   // No Other Choice.
	'563sRDK3rZS31TXCdTY4lfcwrNK'                       => array( .73, .25 ), // Nomadland.
	'o5zvZFVlAsHjv2yXaCMc6AySP7b'                       => array( .62, .35 ), // Nope.
	'uoTZOIXnkcTgJe1emITpsQq7sPu'                       => array( .66, .5 ),  // Obsession.
	'ncoqdHs1poUaBqyKic9YI8ai7MP'                       => array( .66, .25 ), // Ocean’s Eleven.
	'tYuC9kUwqhpDQ3pv1kLMqyMF1Jw'                       => array( .66, .6 ),  // The Odyssey.
	'pFExTkVIrjUNlfNaTxzbQhhFIBj'                       => array( .68, .3 ),  // Oklahoma!
	'eyMWxngd6XbNsEFTzpdsEnwRipH'                       => array( .6, .3 ),   // Oldboy.
	'213Gdu9zjGsVeWQl6p5gJrBq8n8'                       => array( .66, .3 ),  // Once Upon a Time in Anatolia.
	'uwbp1RJkFR5vhaMJPujoB7Qkkgc'                       => array( .72, .25 ), // One Hour Photo.
	'cZgUATpU4NDlsfGj7sRriKJEiLB'                       => array( .74, .3 ),  // One Hundred and One Dalmatians.
	'zpkUscxB4Is9HMbrSkCoWHRIGOw'                       => array( .66, .3 ),  // Oppenheimer.
	'cuihfCvnpeHD6YVVhT9djsbLwMT'                       => array( .76, .35 ), // Ordinary People.
	'hHlFspcHTLGFo8BwOSCsX9eHtbY'                       => array( .7, .35 ),  // Orphan.
	'7HR38hMBl23lf38MAN63y4pKsHz'                       => array( .84, .5 ),  // Past Lives.
	'5Bk7kYSKAuNrxI5BXpDqlsln2P0'                       => array( .73, .25 ), // Paterson.
	'uFvueAhlKsXQacjiKxGBgnBqarf'                       => array( .7, .2 ),   // Pig.
	'zh6IdheEYinU4TPtorWsjx6qPQE'                       => array( .62, .25 ), // Poor Things.
	'3RFmTz5h2UuFWEV4oH00XICBR9y'                       => array( .72, .35 ), // Prisoners.
	'q8GwhIAttJwqmjDtbLW8JvEMMdw'                       => array( .32, .3 ),  // Punch-Drunk Love.
	'5Pan7YhlirewiRShftgZ88T1ljs'                       => array( .62, .25 ), // Red Rooms.
	'cKqCkQiRAEW8jwHFNb1URFzZKRt'                       => array( .66, .4 ),  // The Remains of the Day.
	'1CIaRYKf3zg2Xyce1CSfCMg2Vfw'                       => array( .7, .15 ),  // Resident Evil.
	'5pGWjnM62Zs0S1xRf3TDL1Xizr'                        => array( .7, .2 ),   // Resident Evil.
	'mV2UZZHYiWPKH0AwtMSil1T7DUH'                       => array( .76, .45 ), // Robot & Frank.
	'ljOHSIyTbxdkQFjcJyWKfGm2i2r'                       => array( .7, .25 ),  // Rocky III.
	'tG4e51DQ1PYwqwPCZu98GJOHFb5'                       => array( .68, .35 ), // Send Help.
	'tb0uo01w2kDHiQwTszsLlSusAm4'                       => array( .74, .15 ), // Shin Godzilla.
	'mUAvhPWY4r7O32txXa7VvzKMrhJ'                       => array( .8, .4 ),   // Sholay.
	'uOc2OpI5Js8481mL8G8XMJvZI8j'                       => array( .36, .35 ), // Short Cuts.
	'uTmwbGpjH9GVXz1kjyuKeW0jlI4'                       => array( .22, .35 ), // Short Term 12.
	'meeileDF37uB8ykIs4iFb713ABO'                       => array( .64, .35 ), // Sicario.
	'xQKUQC0e32rkbeiwz4UARJMx2Di'                       => array( .7, .35 ),  // Silent Hill.
	'6TjllWT3cGrPFyqDXurVZ3L8bBi'                       => array( .22, .3 ),  // The Sixth Sense.
	'q0c9O3dIujfV1736akkDW9Kw2YF'                       => array( .69, .5 ),  // Some Kind of Heaven.
	'67qC43OXQESGJCYg7IJHN5F66X0'                       => array( .8, .28 ),  // Spencer.
	'xslNxb3T3HW8dt70ybbR5lrBJRj'                       => array( .66, .2 ),  // Spider-Man 3.
	'sDClXq6niPCHY2I6wwbYw2FZUU2'                       => array( .73, .2 ),  // Spider-Man: Homecoming.
	'x6Dr9i6vhWICxs7hnX2BakcMtPd'                       => array( .24, .7 ),  // Super 8.
	'ysCmtf9Y9fLDChZ88PXId5RbLP1'                       => array( .66, .15 ), // Taken.
	'nGVe984XESYhn5V5zspqQexPekA'                       => array( .68, .2 ),  // The Talented Mr. Ripley.
	'46Os8U0DEPmI0OnvKDxucl6SLVZ'                       => array( .68, .5 ),  // Talk to Me.
	'7BYtnXUfweV6EryNYDpZFeS31Ia'                       => array( .66, .3 ),  // Tenet.
	'wvBx1Q1FcQE1BPLfBbgA3y9aaS1'                       => array( .76, .35 ), // The Texas Chain Saw Massacre.
	'b1bMEMtuiHBX23tfQU5ybNpakVf'                       => array( .74, .5 ),  // The Thin Man.
	'a3FaHEGActk76BeCBingyOvEqnm'                       => array( .7, .3 ),   // This Is Spinal Tap.
	'63lXRzmFrLUjGP7LcyThifHY1dm'                       => array( .72, .3 ),  // Thor: Love and Thunder.
	'bkma3r5ab6HBwjJakM4SRFCar2d'                       => array( .68, .3 ),  // Triangle of Sadness.
	'uaIcxbF4LTdMBsiLyXROCQ7mEhZ'                       => array( .76, .1 ),  // True Grit.
	'8h0jA549pc2qbV5Yu1xJQnA7DLT'                       => array( .76, .2 ),  // Unforgiven.
	'fRGxZuo7jJUWQsVg9PREb98Aclp'                       => array( .7, .25 ),  // Whiplash.
	'yaiCNd5XfvSKgMgUs4PxuGAg6nV'                       => array( .66, .45 ), // The Wizard of Oz.
	'9ObUDVAFRjF1J9fJ7aYD33hM85'                        => array( .75, .2 ),  // Wuthering Heights.
	'okjEw4GrEqn4seWkvUHIUXogQZD'                       => array( .7, .25 ),  // You’re Next.
);
