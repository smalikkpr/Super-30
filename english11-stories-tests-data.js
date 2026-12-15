// Class 11 English-I, Paper B: which story fits this moral? (free). Board morals: 2026 papers, 9 boards, both groups.
const UNIT = {
 "id": "c11-stories",
 "short": "Stories",
 "cls": "Class 11",
 "subject": "English-I",
 "unit": "Paper B",
 "title": "Stories: Morals Practice",
 "back": "english11.html",
 "categories": [
  {
   "id": "morals",
   "name": "Which Story Fits This Moral?",
   "instruction": "This moral (or story) is in your paper. Choose the one that fits.",
   "tests": [
    [
     {
      "q": "“As you sow, so shall you reap.”",
      "options": [
       "The King and the Spider",
       "Akbar, Birbal and the Crows",
       "The Camel and the Jackal",
       "The Thirsty Crow"
      ],
      "answer": 2,
      "why": {
       "en": "The jackal got the camel beaten, so the camel made him suffer too. You can also write: Three Friends and a Bag of Gold.",
       "ur": "جیسا کرو گے ویسا بھرو گے۔"
      },
      "tag": "Bahawalpur 2026 (G1); Faisalabad 2026 (G2)"
     },
     {
      "q": "“A stitch in time saves nine.”",
      "options": [
       "The Foolish Stag",
       "The Lion and the Mouse",
       "The Merchant and the Horse’s Nail",
       "The Bee and the Dove"
      ],
      "answer": 2,
      "why": {
       "en": "The merchant did not fix one nail in time, so he lost everything.",
       "ur": "وقت پر کیا گیا چھوٹا کام بڑے نقصان سے بچاتا ہے۔"
      },
      "tag": "Bahawalpur 2026 (G1); Sahiwal 2026 (G1)"
     },
     {
      "q": "“Pride hath a fall.”",
      "options": [
       "The Hare and the Tortoise",
       "The Bee and the Dove",
       "The Merchant and the Horse’s Nail",
       "The Thirsty Crow"
      ],
      "answer": 0,
      "why": {
       "en": "The proud hare slept during the race and lost it. You can also write: The Foolish Stag; The Blue Jackal.",
       "ur": "غرور کا سر نیچا۔"
      },
      "tag": "Bahawalpur 2026 (G2); Multan 2026 (G2)"
     },
     {
      "q": "“Tit for tat.”",
      "options": [
       "The Thirsty Crow",
       "The Old Farmer and His Sons",
       "The Fisherman and the Little Fish",
       "The Camel and the Jackal"
      ],
      "answer": 3,
      "why": {
       "en": "The camel paid the jackal back in the same way.",
       "ur": "جیسے کو تیسا۔"
      },
      "tag": "Bahawalpur 2026 (G2)"
     },
     {
      "q": "“A bird in hand is worth two in the bush.”",
      "options": [
       "The Bat in the War of Birds and Animals",
       "The Fisherman and the Little Fish",
       "Akbar, Birbal and the Crows",
       "The Bee and the Dove"
      ],
      "answer": 1,
      "why": {
       "en": "The fisherman kept the small fish in his hand and did not wait for a bigger one. The moral has the word “bird”, but the story need not be about a bird.",
       "ur": "نو نقد نہ تیرہ ادھار۔"
      },
      "tag": "DG Khan 2026 (G1)"
     },
     {
      "q": "“Haste makes waste.”",
      "options": [
       "The King and the Spider",
       "The Old Farmer and His Sons",
       "The Wolf and the Lamb",
       "The Hunter and His Faithful Dog"
      ],
      "answer": 3,
      "why": {
       "en": "The hunter killed his faithful dog in a hurry, before he learned the truth. You can also write: The Hen that Laid Golden Eggs.",
       "ur": "جلدی کا کام شیطان کا۔"
      },
      "tag": "DG Khan 2026 (G2); Gujranwala 2026 (G1); Lahore 2026 (G1)"
     },
     {
      "q": "“Perseverance paves the way for success.”",
      "options": [
       "The Blue Jackal",
       "Three Friends and a Bag of Gold",
       "The King and the Spider",
       "The Foolish Stag"
      ],
      "answer": 2,
      "why": {
       "en": "The spider kept trying, and the king learned to try again. “Perseverance” means “trying again and again”.",
       "ur": "مسلسل کوشش کامیابی کا راستہ بناتی ہے۔"
      },
      "tag": "Faisalabad 2026 (G1)"
     },
     {
      "q": "“A liar will not be believed, even when he speaks the truth.”",
      "options": [
       "The Boy Who Cried Wolf",
       "The Merchant and the Horse’s Nail",
       "The Hare and the Tortoise",
       "The Old Farmer and His Sons"
      ],
      "answer": 0,
      "why": {
       "en": "The boy had lied so often that no one came when the wolf was real.",
       "ur": "جھوٹے کی سچی بات پر بھی کوئی یقین نہیں کرتا۔"
      },
      "tag": "Faisalabad 2026 (G1); Sahiwal 2026 (G2)"
     },
     {
      "q": "“Necessity is the mother of invention.”",
      "options": [
       "The Thief and His Mother",
       "The Thirsty Crow",
       "The Wolf and the Lamb",
       "The Fisherman and the Little Fish"
      ],
      "answer": 1,
      "why": {
       "en": "The crow needed water, so he found a new way to raise it.",
       "ur": "ضرورت ایجاد کی ماں ہے۔"
      },
      "tag": "Faisalabad 2026 (G2); Multan 2026 (G1)"
     },
     {
      "q": "“Give him an inch, and he will take an ell.”",
      "options": [
       "The Arab and His Camel",
       "The Hare and the Tortoise",
       "The Prince and the Seed",
       "The Lion and the Mouse"
      ],
      "answer": 0,
      "why": {
       "en": "The Arab gave a little space to the camel, and the camel took the whole tent.",
       "ur": "انگلی پکڑاؤ تو پہنچا پکڑ لیتا ہے۔"
      },
      "tag": "Gujranwala 2026 (G1)"
     },
     {
      "q": "“United we stand, divided we fall.”",
      "options": [
       "The Merchant and the Horse’s Nail",
       "The Old Farmer and His Sons",
       "Akbar, Birbal and the Crows",
       "The Blue Jackal"
      ],
      "answer": 1,
      "why": {
       "en": "The sons could not break the bundle, but they broke the single sticks easily.",
       "ur": "اتحاد میں برکت ہے، نااتفاقی میں تباہی۔"
      },
      "tag": "Gujranwala 2026 (G2); Sahiwal 2026 (G2)"
     }
    ],
    [
     {
      "q": "“Greed is a curse.”",
      "options": [
       "The Bee and the Dove",
       "The Hen that Laid Golden Eggs",
       "The Thirsty Crow",
       "The Hare and the Tortoise"
      ],
      "answer": 1,
      "why": {
       "en": "The greedy owner killed the hen to get all the gold and lost everything. You can also write: Three Friends and a Bag of Gold; King Midas and the Golden Touch.",
       "ur": "لالچ بری بلا ہے۔"
      },
      "tag": "Gujranwala 2026 (G2)"
     },
     {
      "q": "“Honesty is the best policy.”",
      "options": [
       "The Old Farmer and His Sons",
       "The Prince and the Seed",
       "The Wolf and the Lamb",
       "The Thirsty Crow"
      ],
      "answer": 1,
      "why": {
       "en": "The honest prince told the truth about his seed and won the throne. You can also write: The Boy Who Cried Wolf; The Bat in the War of Birds and Animals.",
       "ur": "ایمان داری بہترین حکمتِ عملی ہے۔"
      },
      "tag": "Lahore 2026 (G1); Sargodha 2026 (G1)"
     },
     {
      "q": "“A friend in need is a friend indeed.”",
      "options": [
       "Two Friends and a Bear",
       "King Midas and the Golden Touch",
       "The Foolish Stag",
       "The Merchant and the Horse’s Nail"
      ],
      "answer": 0,
      "why": {
       "en": "The false friend ran away when the bear came. A true friend helps in trouble. You can also write: The Bee and the Dove.",
       "ur": "دوست وہ جو مصیبت میں کام آئے۔"
      },
      "tag": "Lahore 2026 (G2); Multan 2026 (G1); Rawalpindi 2026 (G2)"
     },
     {
      "q": "“A witty answer will serve its purpose.”",
      "options": [
       "Akbar, Birbal and the Crows",
       "The Hen that Laid Golden Eggs",
       "The Arab and His Camel",
       "The Hunter and His Faithful Dog"
      ],
      "answer": 0,
      "why": {
       "en": "Birbal pleased the emperor with a clever answer. “Witty” means “clever and funny”.",
       "ur": "حاضر جوابی کام آ جاتی ہے۔"
      },
      "tag": "Lahore 2026 (G2)"
     },
     {
      "q": "“Love and kindness are never wasted.”",
      "options": [
       "The Boy Who Cried Wolf",
       "The Lion and the Mouse",
       "The Wolf and the Lamb",
       "Three Friends and a Bag of Gold"
      ],
      "answer": 1,
      "why": {
       "en": "The lion was kind to the mouse, and later the mouse saved his life. You can also write: The Bee and the Dove.",
       "ur": "محبت اور مہربانی کبھی ضائع نہیں جاتی۔"
      },
      "tag": "Multan 2026 (G2)"
     },
     {
      "q": "“Try, try again until you succeed.”",
      "options": [
       "The Foolish Stag",
       "The Arab and His Camel",
       "The King and the Spider",
       "The Thief and His Mother"
      ],
      "answer": 2,
      "why": {
       "en": "The spider fell many times but did not stop, and the king won his war in the same way.",
       "ur": "کوشش کرتے رہو جب تک کامیاب نہ ہو جاؤ۔"
      },
      "tag": "Rawalpindi 2026 (G1)"
     },
     {
      "q": "“Slow and steady wins the race.”",
      "options": [
       "The Hen that Laid Golden Eggs",
       "The Bat in the War of Birds and Animals",
       "The Wolf and the Lamb",
       "The Hare and the Tortoise"
      ],
      "answer": 3,
      "why": {
       "en": "The tortoise was slow, but he did not stop, so he won.",
       "ur": "آہستہ مگر مسلسل چلنے والا ہی جیتتا ہے۔"
      },
      "tag": "Rawalpindi 2026 (G1)"
     },
     {
      "q": "“A rolling stone gathers no moss.”",
      "options": [
       "The Bat in the War of Birds and Animals",
       "The Merchant and the Horse’s Nail",
       "Akbar, Birbal and the Crows",
       "The Lion and the Mouse"
      ],
      "answer": 0,
      "why": {
       "en": "The bat kept changing sides and got a place with neither. The moral means: a person who keeps changing gains nothing.",
       "ur": "بار بار جگہ بدلنے والا کچھ حاصل نہیں کرتا۔"
      },
      "tag": "Rawalpindi 2026 (G2); Sargodha 2026 (G2)"
     },
     {
      "q": "“All that glitters is not gold.”",
      "options": [
       "The Old Farmer and His Sons",
       "The Bee and the Dove",
       "The Foolish Stag",
       "The King and the Spider"
      ],
      "answer": 2,
      "why": {
       "en": "The stag loved his beautiful horns, but they caught in the bushes and caused his death. You can also write: King Midas and the Golden Touch.",
       "ur": "ہر چمکتی چیز سونا نہیں ہوتی۔"
      },
      "tag": "Sahiwal 2026 (G1)"
     },
     {
      "q": "“Might is right.”",
      "options": [
       "The Thirsty Crow",
       "The Prince and the Seed",
       "The Wolf and the Lamb",
       "The Fisherman and the Little Fish"
      ],
      "answer": 2,
      "why": {
       "en": "The strong wolf had no real reason, but he still ate the weak lamb.",
       "ur": "جس کی لاٹھی اس کی بھینس۔"
      },
      "tag": "Sargodha 2026 (G1)"
     },
     {
      "q": "“Nip the evil in the bud.”",
      "options": [
       "The King and the Spider",
       "The Fisherman and the Little Fish",
       "Two Friends and a Bear",
       "The Thief and His Mother"
      ],
      "answer": 3,
      "why": {
       "en": "The mother did not stop her son’s first small theft, so he became a criminal.",
       "ur": "برائی کو شروع ہی میں روک دو۔"
      },
      "tag": "Sargodha 2026 (G2)"
     }
    ],
    [
     {
      "q": "“It is no use crying over spilt milk.”",
      "options": [
       "The Hunter and His Faithful Dog",
       "The Lion and the Mouse",
       "Akbar, Birbal and the Crows",
       "The Old Farmer and His Sons"
      ],
      "answer": 0,
      "why": {
       "en": "The hunter was sorry after he killed his dog, but it was too late. You can also write: The Hen that Laid Golden Eggs.",
       "ur": "اب پچھتائے کیا ہوت جب چڑیاں چگ گئیں کھیت۔"
      }
     },
     {
      "q": "“Contentment is true wealth.”",
      "options": [
       "Two Friends and a Bear",
       "King Midas and the Golden Touch",
       "The King and the Spider",
       "The Wolf and the Lamb"
      ],
      "answer": 1,
      "why": {
       "en": "Midas had gold everywhere, but he was not happy until he gave it up. You can also write: The Hen that Laid Golden Eggs.",
       "ur": "قناعت سب سے بڑی دولت ہے۔"
      }
     },
     {
      "q": "“Beware of false friends.”",
      "options": [
       "The Hare and the Tortoise",
       "Two Friends and a Bear",
       "The Thirsty Crow",
       "The Thief and His Mother"
      ],
      "answer": 1,
      "why": {
       "en": "One friend climbed the tree and left the other alone with the bear. You can also write: The Camel and the Jackal.",
       "ur": "جھوٹے دوستوں سے ہوشیار رہو۔"
      }
     },
     {
      "q": "“He who digs a pit for others falls into it himself.”",
      "options": [
       "The Lion and the Mouse",
       "The Fisherman and the Little Fish",
       "The Hare and the Tortoise",
       "Three Friends and a Bag of Gold"
      ],
      "answer": 3,
      "why": {
       "en": "Each friend planned to kill the others, and all of them died. You can also write: The Camel and the Jackal.",
       "ur": "جو دوسروں کے لیے گڑھا کھودتا ہے خود اس میں گرتا ہے۔"
      }
     },
     {
      "q": "“A leopard cannot change its spots.”",
      "options": [
       "Two Friends and a Bear",
       "The Merchant and the Horse’s Nail",
       "The Blue Jackal",
       "The Old Farmer and His Sons"
      ],
      "answer": 2,
      "why": {
       "en": "The jackal was blue outside, but his howl showed that he was still a jackal.",
       "ur": "فطرت نہیں بدلتی۔"
      }
     },
     {
      "q": "“God helps those who help themselves.”",
      "options": [
       "The Thief and His Mother",
       "The Thirsty Crow",
       "The Hen that Laid Golden Eggs",
       "The Wolf and the Lamb"
      ],
      "answer": 1,
      "why": {
       "en": "The crow did not sit and cry. He worked hard and got the water. You can also write: The King and the Spider.",
       "ur": "ہمتِ مرداں مددِ خدا۔"
      }
     },
     {
      "q": "“Spare the rod and spoil the child.”",
      "options": [
       "The Thief and His Mother",
       "The Foolish Stag",
       "The Bee and the Dove",
       "Akbar, Birbal and the Crows"
      ],
      "answer": 0,
      "why": {
       "en": "The mother praised her son’s theft and did not punish him, so he was spoiled.",
       "ur": "بے جا لاڈ پیار بچے کو بگاڑ دیتا ہے۔"
      }
     },
     {
      "q": "“He who sits on two stools falls between them.”",
      "options": [
       "The Bat in the War of Birds and Animals",
       "The Old Farmer and His Sons",
       "King Midas and the Golden Touch",
       "The Prince and the Seed"
      ],
      "answer": 0,
      "why": {
       "en": "The bat wanted to be with both sides, and both turned him out.",
       "ur": "دو کشتیوں کا سوار ڈوب جاتا ہے۔"
      }
     },
     {
      "q": "“Where there is a will, there is a way.”",
      "options": [
       "The Hunter and His Faithful Dog",
       "King Midas and the Golden Touch",
       "The King and the Spider",
       "The Wolf and the Lamb"
      ],
      "answer": 2,
      "why": {
       "en": "The king did not lose hope. He had a strong will, so he found the way to victory. You can also write: The Thirsty Crow.",
       "ur": "جہاں چاہ وہاں راہ۔"
      }
     },
     {
      "q": "“One good turn deserves another.”",
      "options": [
       "The Bat in the War of Birds and Animals",
       "The Arab and His Camel",
       "Three Friends and a Bag of Gold",
       "The Bee and the Dove"
      ],
      "answer": 3,
      "why": {
       "en": "The dove saved the bee, and then the bee saved the dove. You can also write: The Lion and the Mouse.",
       "ur": "نیکی کا بدلہ نیکی ہے۔"
      }
     }
    ],
    [
     {
      "q": "You have prepared the story “The Merchant and the Horse’s Nail”. Which of these morals does it fit?",
      "options": [
       "Might is right.",
       "A friend in need is a friend indeed.",
       "Tit for tat.",
       "Prevention is better than cure."
      ],
      "answer": 3,
      "why": {
       "en": "A small repair in time would have saved the horse and the goods.",
       "ur": "پرہیز علاج سے بہتر ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Camel and the Jackal”. Which of these morals does it fit?",
      "options": [
       "A bird in hand is worth two in the bush.",
       "Slow and steady wins the race.",
       "Tit for tat.",
       "Necessity is the mother of invention."
      ],
      "answer": 2,
      "why": {
       "en": "The camel gave the jackal the same treatment.",
       "ur": "جیسے کو تیسا۔"
      }
     },
     {
      "q": "You have prepared the story “The Foolish Stag”. Which of these morals does it fit?",
      "options": [
       "Appearances are often deceptive.",
       "Union is strength.",
       "Try, try again till you succeed.",
       "A stitch in time saves nine."
      ],
      "answer": 0,
      "why": {
       "en": "The beautiful horns harmed him, and the thin legs had helped him.",
       "ur": "ظاہر اکثر دھوکا دیتا ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Arab and His Camel”. Which of these morals does it fit?",
      "options": [
       "Where there is a will, there is a way.",
       "Give him an inch, and he will take an ell.",
       "Honesty is the best policy.",
       "Slow and steady wins the race."
      ],
      "answer": 1,
      "why": {
       "en": "The camel first put in his head and then took the whole tent.",
       "ur": "انگلی پکڑاؤ تو پہنچا پکڑ لیتا ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Boy Who Cried Wolf”. Which of these morals does it fit?",
      "options": [
       "Greed is a curse.",
       "Little by little does the trick.",
       "Once a liar, always a liar.",
       "Union is strength."
      ],
      "answer": 2,
      "why": {
       "en": "People thought that the boy was lying again.",
       "ur": "ایک بار کا جھوٹا ہمیشہ جھوٹا سمجھا جاتا ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Hen that Laid Golden Eggs”. Which of these morals does it fit?",
      "options": [
       "A friend in need is a friend indeed.",
       "Nip the evil in the bud.",
       "A witty answer serves its purpose.",
       "All covet, all lose."
      ],
      "answer": 3,
      "why": {
       "en": "“Covet” means “want greedily”. The owner wanted all the gold and lost it all.",
       "ur": "سب کچھ چاہنے والا سب کھو دیتا ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Old Farmer and His Sons”. Which of these morals does it fit?",
      "options": [
       "Many hands make light work.",
       "Look before you leap.",
       "Pride hath a fall.",
       "A bird in hand is worth two in the bush."
      ],
      "answer": 0,
      "why": {
       "en": "The sons learned to live and work together.",
       "ur": "مل کر کام کرنے سے کام آسان ہو جاتا ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Fisherman and the Little Fish”. Which of these morals does it fit?",
      "options": [
       "Something is better than nothing.",
       "Spare the rod and spoil the child.",
       "Truth will out.",
       "One good turn deserves another."
      ],
      "answer": 0,
      "why": {
       "en": "A small fish now was better than only a promise.",
       "ur": "کچھ نہ ہونے سے کچھ ہونا بہتر ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Wolf and the Lamb”. Which of these morals does it fit?",
      "options": [
       "Union is strength.",
       "A tyrant can always find an excuse.",
       "Haste makes waste.",
       "Kindness is never wasted."
      ],
      "answer": 1,
      "why": {
       "en": "A “tyrant” is a cruel ruler. The wolf made one false excuse after another.",
       "ur": "ظالم کو ظلم کا بہانہ مل ہی جاتا ہے۔"
      }
     },
     {
      "q": "You have prepared the story “The Blue Jackal”. Which of these morals does it fit?",
      "options": [
       "Necessity is the mother of invention.",
       "Truth will out.",
       "A friend in need is a friend indeed.",
       "Many hands make light work."
      ],
      "answer": 1,
      "why": {
       "en": "The jackal hid the truth for some time, but at last everyone knew it.",
       "ur": "سچ چھپ نہیں سکتا۔"
      }
     }
    ],
    [
     {
      "q": "“If at first you do not succeed, try once more.”",
      "options": [
       "The Fisherman and the Little Fish",
       "The Bat in the War of Birds and Animals",
       "The Wolf and the Lamb",
       "The King and the Spider"
      ],
      "answer": 3,
      "why": {
       "en": "It means the same as “Try, try again”. The spider did not give up.",
       "ur": "ایک بار ناکام ہو تو پھر کوشش کرو۔"
      }
     },
     {
      "q": "“Think twice before you act.”",
      "options": [
       "The Old Farmer and His Sons",
       "The Thirsty Crow",
       "The Hunter and His Faithful Dog",
       "The Lion and the Mouse"
      ],
      "answer": 2,
      "why": {
       "en": "It means the same as “Look before you leap”. The hunter acted without thinking. You can also write: The Hen that Laid Golden Eggs.",
       "ur": "کام سے پہلے اچھی طرح سوچ لو۔"
      }
     },
     {
      "q": "“A small leak will sink a great ship.”",
      "options": [
       "The Merchant and the Horse’s Nail",
       "The Bee and the Dove",
       "The King and the Spider",
       "Akbar, Birbal and the Crows"
      ],
      "answer": 0,
      "why": {
       "en": "It means the same as “A stitch in time saves nine”. One small nail caused a very big loss.",
       "ur": "چھوٹی سی غفلت بڑا نقصان کر دیتی ہے۔"
      }
     },
     {
      "q": "“Real friends are known in the time of trouble.”",
      "options": [
       "The Hare and the Tortoise",
       "Two Friends and a Bear",
       "The Hen that Laid Golden Eggs",
       "The Foolish Stag"
      ],
      "answer": 1,
      "why": {
       "en": "It means the same as “A friend in need is a friend indeed”. You can also write: The Bee and the Dove.",
       "ur": "سچے دوست کی پہچان مصیبت میں ہوتی ہے۔"
      }
     },
     {
      "q": "“Evil must be checked at the very start.”",
      "options": [
       "The Thirsty Crow",
       "The Lion and the Mouse",
       "The Thief and His Mother",
       "The Fisherman and the Little Fish"
      ],
      "answer": 2,
      "why": {
       "en": "It means the same as “Nip the evil in the bud”. “Checked” means “stopped”. You can also write: The Arab and His Camel.",
       "ur": "برائی کو ابتدا ہی میں روکنا چاہیے۔"
      }
     },
     {
      "q": "“Avarice brings ruin.”",
      "options": [
       "Three Friends and a Bag of Gold",
       "The Old Farmer and His Sons",
       "The Thirsty Crow",
       "The Hare and the Tortoise"
      ],
      "answer": 0,
      "why": {
       "en": "“Avarice” means “greed”. The three friends died because of their greed for gold. You can also write: The Hen that Laid Golden Eggs; King Midas and the Golden Touch.",
       "ur": "لالچ تباہی لاتا ہے۔"
      }
     },
     {
      "q": "“Even the weak can help the strong.”",
      "options": [
       "The Merchant and the Horse’s Nail",
       "The Blue Jackal",
       "Three Friends and a Bag of Gold",
       "The Lion and the Mouse"
      ],
      "answer": 3,
      "why": {
       "en": "The little mouse cut the net and saved the mighty lion. You can also write: The Bee and the Dove.",
       "ur": "کمزور بھی طاقتور کے کام آ سکتا ہے۔"
      }
     },
     {
      "q": "“Never judge a thing by its looks.”",
      "options": [
       "The Foolish Stag",
       "The Boy Who Cried Wolf",
       "The Old Farmer and His Sons",
       "The Camel and the Jackal"
      ],
      "answer": 0,
      "why": {
       "en": "It means the same as “Appearances are often deceptive”. The ugly legs were useful, and the beautiful horns were not.",
       "ur": "کسی چیز کو صرف ظاہر سے نہ پرکھو۔"
      }
     },
     {
      "q": "“The strong always oppress the weak.”",
      "options": [
       "The Fisherman and the Little Fish",
       "The Wolf and the Lamb",
       "The Prince and the Seed",
       "The King and the Spider"
      ],
      "answer": 1,
      "why": {
       "en": "It means the same as “Might is right”. The wolf used his power against the lamb.",
       "ur": "طاقتور ہمیشہ کمزور پر ظلم کرتا ہے۔"
      }
     },
     {
      "q": "“Need teaches us new ways.”",
      "options": [
       "The Thief and His Mother",
       "The Thirsty Crow",
       "The Bat in the War of Birds and Animals",
       "The Wolf and the Lamb"
      ],
      "answer": 1,
      "why": {
       "en": "It means the same as “Necessity is the mother of invention”.",
       "ur": "ضرورت انسان کو نئے راستے سکھاتی ہے۔"
      }
     }
    ]
   ],
   "testNames": [
    "Test 1: Morals of the 2026 papers (A)",
    "Test 2: Morals of the 2026 papers (B)",
    "Test 3: Other important morals",
    "Test 4: From the story to its moral",
    "Test 5: New words, same meaning"
   ],
   "note": "In the exam you get a moral and you must think of a story. First ask: what does this moral mean? Then choose the story that shows it. After every answer you will see the reason, the Urdu meaning, and any other story that also fits."
  }
 ]
};
