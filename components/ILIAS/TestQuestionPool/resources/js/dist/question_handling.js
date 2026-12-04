/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

var ilias = {}; //namespace
var icount = 0; //interaction count
ilias.UTILS={};
ilias.questions = {
	answers: Object,
	success: "not attempted",
	default_feedback: true
};

ilias.questions.txt = {
	wrong_answers: "Incorrect Items",
	wrong_answers_single: "Incorrect Choice.",
	tries_remaining: "Tries Remaining",
	please_try_again: "Please try again!",
	all_answers_correct: "Correct!",
	enough_answers_correct: 'Correct, but not the best solution!',
	nr_of_tries_exceeded: "Number of tries exceeded.",
	correct_answers_separator: "or",
	correct_answers_shown: "Correct solution see above.",
	correct_answers_also: "Also correct are:",
	correct_answer_also: "Also correct is:",
	ov_all_correct: "You have correctly answered all questions.",
	ov_some_correct: "You have correctly answered [x] out of [y] questions.",
	ov_wrong_answered: "The following questions were not answered or answered wrong",
	please_select: "Please Select",
	submit_answers: "Submit"
};

// these question types disable themself in checkAnswers instead of showCorrectAnswers
ilias.questions.enhancedQuestionTypes = [
    "assMatchingQuestion"
];

ilias.questions.questionTypesSupportingPartialScoring = [
	"assKprimChoice",
	"assClozeTest"
];

ilias.questions.init = function() {
	ilias.questions.shuffle();
};

ilias.questions.refresh_lang = function() {
	jQuery(".ilc_qinput_ClozeGapSelect").each(function(){
        if (!$(this).prop("disabled")) {
            $(this).prepend(`<option id='-1' value='-1' selected='selected'>-- ${ilias.questions.txt.please_select} --</option>`);
            $(this).val("");
        }
	});

	jQuery("input[value='TXT_SUBMIT_ANSWERS']").val(ilias.questions.txt.submit_answers);
};

ilias.questions.shuffleAll = function() {
	//shuffle questions
	for (var k in questions) {
		if (questions[k].shuffle === true) {
			ilias.questions.swapper(questions[k].answers);
		}
	}
};

ilias.questions.shuffle = function(a_question) {
	//shuffle questions
	if (!a_question.answers) {return;}
	if (a_question.shuffle === true) {
		ilias.questions.swapper(a_question.answers);
	}
};

ilias.questions.swapper = function(a)
{
	var i,L;
	i = L = a.length;
	while (i--)
	{
		var r = Math.floor(Math.random()*L);
		var x = a[i];
		a[i] = a[r];
		a[r] = x;
	}
};

ilias.questions.initAnswer = function(a_id, tries, passed, scored_points = null) {
	if (!answers[a_id]) {	// to keep answers[a_id].areas intact if initialized before
		answers[a_id] = {};
	}
	answers[a_id].tries = tries;
	answers[a_id].wrong = 0;
	answers[a_id].passed = passed;
	answers[a_id].scored_points = scored_points;
	answers[a_id].answer = new Array();
	answers[a_id].interactionId=null;
	if (tries > 0 && (answers[a_id].tries >= questions[a_id].nr_of_tries || passed)) {
		answers[a_id].passed = passed;
		ilias.questions.showFeedback(a_id);
	}
};

ilias.questions.checkAnswers = function(a_id) {
	if (!answers[a_id]) {
		ilias.questions.initAnswer(a_id, 0, null);
	}
	answers[a_id].tries++;

	var call = "ilias.questions."+questions[a_id].type+"("+a_id+")";

	eval(call);


	if (typeof il.LearningModule != "undefined") {
		il.LearningModule.processAnswer(ilias.questions);
	}

	// forward answer to self assessment question handler (non-scorm)
	if (typeof ilCOPageQuestionHandler != "undefined") {
		ilCOPageQuestionHandler.processAnswer(questions[a_id].type, a_id, answers[a_id]);
	}
};

ilias.questions.handleMCImages = function(a_id) {

	if(questions[a_id].path === undefined)
	{
		return;
	}

	jQuery('div#container' + a_id + ' input.order').each(function(key, node){
		for (var i=0;i<questions[a_id].answers.length;i++) {
			if (questions[a_id].answers[i].order == node.value) {
				var img = questions[a_id].answers[i].image;
				if (img.length) {
					var text_node = jQuery(node).closest('.ilc_qanswer_Answer').find('.answertext');
					if (questions[a_id].thumb > 0) {
						jQuery(text_node).before('<a class="ilc_qimgd_ImageDetailsLink" href="' + questions[a_id].path + img + '" target="_blank">' +
							'<img class="ilc_qimg_QuestionImage" src="' + questions[a_id].path + 'thumb.' + img + '" onerror="this.removeAttribute(\'onerror\'); this.style.maxHeight=\'' + questions[a_id].thumb + 'px\'; this.style.maxWidth=\'' + questions[a_id].thumb + 'px\'; this.src=\'' + questions[a_id].path + img + '\';" /></a>');
					} else {
						jQuery(text_node).before('<img class="ilc_qimg_QuestionImage" src="' + questions[a_id].path + img + '" />');
					}

				}
			}
		}

	});
};

ilias.questions.handleKprimImages = function(a_id) {

	if(questions[a_id].path === undefined)
	{
		return;
	}

	jQuery('div#container' + a_id + ' .answers').each(function() {
		var $firstOption = jQuery(this).find('input[type="radio"]:first');
		for (var i=0;i<questions[a_id].answers.length;i++) {
			if ('kprim_choice_' + a_id + '_result_' + questions[a_id].answers[i].order == $firstOption.prop("name")) {
				var img = questions[a_id].answers[i].image;
				if (img.length) {
					var text_node = $firstOption.closest('tr').find('.answertext');
					if (questions[a_id].thumb > 0) {
						jQuery(text_node).before('<a class="ilc_qimgd_ImageDetailsLink" href="' + questions[a_id].path + img + '" target="_blank">' +
							'<img class="ilc_qimg_QuestionImage" src="' + questions[a_id].path + 'thumb.' + img + '" onerror="this.removeAttribute(\'onerror\'); this.style.maxHeight=\'' + questions[a_id].thumb + 'px\'; this.style.maxWidth=\'' + questions[a_id].thumb + 'px\'; this.src=\'' + questions[a_id].path + img + '\';" /></a>');
					} else {
						jQuery(text_node).before('<img class="ilc_qimg_QuestionImage" src="' + questions[a_id].path + img + '" />');
					}

				}
			}
		}

	});
};

ilias.questions.assSingleChoice = function(a_id) {

	var a_node = jQuery('input[name="answers'+a_id+'"]');
	var tocheck = "points";

	answers[a_id].wrong = 0;
	answers[a_id].passed = true;
	answers[a_id].choice = [];

	var checked_right = false;

	for (var i=0;i<a_node.length;i++) {
		if ((!a_node.get(i).checked && questions[a_id].answers[i][tocheck] > 0)
			|| (a_node.get(i).checked && questions[a_id].answers[i][tocheck] <= 0))
		{
			answers[a_id].wrong++;
			answers[a_id].answer[i]=false;
		} else {
			if (a_node.get(i).checked)
			{
				checked_right = true;
			}
			answers[a_id].answer[i]=true;
		}
		if (a_node.get(i).checked)
		{
			answers[a_id].choice.push(a_node.get(i).value);
		}
	}

	answers[a_id].passed = checked_right; // #10772

	ilias.questions.showFeedback(a_id);
};

ilias.questions.assMultipleChoice = function(a_id) {

	var a_node = jQuery('input[name="answers'+a_id+'"]');
	var tocheck = "points_checked";

	answers[a_id].wrong = 0;
	answers[a_id].passed = true;
	answers[a_id].choice = [];

	for (var i=0;i<a_node.length;i++) {
		if ((!a_node.get(i).checked && questions[a_id].answers[i][tocheck] > 0)
			|| (a_node.get(i).checked && questions[a_id].answers[i][tocheck] <= 0))
		{
			answers[a_id].wrong++;
			answers[a_id].passed = false;
			answers[a_id].answer[i]=false;

		} else {
			answers[a_id].answer[i]=true;
		}
		if (a_node.get(i).checked)
		{
			answers[a_id].choice.push(a_node.get(i).value);
		}

	}
	ilias.questions.showFeedback(a_id);
};

ilias.questions.assKprimChoice = function(a_id) {

	answers[a_id].wrong = 0;
	answers[a_id].passed = true;
	answers[a_id].isBestSolution = true;
	answers[a_id].choice = [];

	for (var i = 0; i < questions[a_id].answers.length; i++)
	{
		var answer = questions[a_id].answers[i];
		var input = jQuery('input[name="kprim_choice_'+a_id+'_result_'+answer.order+'"]:checked');

		answers[a_id].answer[i] = true;

		if( !input || jQuery(input).val() != questions[a_id].answers[i]['correctness'] )
		{
			answers[a_id].isBestSolution = false;
			answers[a_id].wrong++;
			answers[a_id].answer[i] = false;
		}

		if( input )
		{
			answers[a_id].choice.push(answer.order);
		}
	}

	if( answers[a_id].wrong > questions[a_id].num_allowed_failures )
	{
		answers[a_id].passed = false;
	}

	ilias.questions.showFeedback(a_id);
};

ilias.questions.assTextQuestion = function(a_id) {
	jQuery('#button'+a_id).prop("disabled",true);
	jQuery('#textarea'+a_id).prop("disabled",true);
	jQuery('#feedback'+a_id).addClass("ilc_qfeedr_FeedbackRight");
	jQuery('#feedback'+a_id).html('<b>Answer submitted!</b><br>');
	const el = document.getElementById("feedback" + a_id);
	if (el) {
		el.style.display = '';
		il.Util.renderMathJax([el]);
	}
	answers[a_id].passed = true;
	ilias.questions.scormHandler(a_id,"neutral",jQuery('#textarea'+a_id).val());
};

ilias.questions.assOrderingQuestion = function(a_id) {

	var result = document.querySelectorAll(`#order${a_id} > .answers`);

	answers[a_id].wrong = 0;
	answers[a_id].passed = true;
	answers[a_id].choice = [];

	for (var i=0;i<result.length;i++) {
		if (i+1 !== parseInt(result[i].id))
		{
			answers[a_id].passed = false;
			answers[a_id].wrong ++;
			answers[a_id].answer[i]=false;
		} else {
			answers[a_id].answer[i]=true;
		}
		answers[a_id].choice.push(result[i].id);
	}
	ilias.questions.showFeedback(a_id);
};


ilias.questions.handleMatchingImages = function(a_id) {
	var question = questions[a_id];
	var insertHtml = function(selector, html) {
		if (!html) {
			return;
		}

		document.querySelector(selector)?.insertAdjacentHTML('afterbegin', html);
	};

	question.terms.forEach(term => {
		insertHtml(
			`#term_${term.id} .ilc_qanswer_Answer`,
			term.html
		);
	});

	question.definitions.forEach(definition => {
		insertHtml(
			`#definition_${definition.id} .ilMatchingQuestionDefinition .ilc_qanswer_Answer`,
			definition.html
		);
	});
};

ilias.questions.handleOrderingImages = function(a_id) {

	if(questions[a_id].path === undefined)
	{
		return;
	}

	jQuery("ul#order" + a_id + " div.answertext").each(function(id, node){
		var src = jQuery(node).html();
		jQuery(node).html('<img class="ilc_qimg_QuestionImage" src="' + questions[a_id].path + "thumb." + src + '" />');
		jQuery(node).parent().height("auto");
	});
};

ilias.questions.assOrderingHorizontal = function(a_id) {

	var result = document.querySelectorAll(`#order${a_id} > .answers`);

	answers[a_id].wrong = 0;
	answers[a_id].passed = true;
	answers[a_id].choice = [];

	for (var i=0;i<result.length;i++) {
		if (i+1 !== parseInt(result[i].id))
		{
			answers[a_id].passed = false;
			answers[a_id].wrong ++;
			answers[a_id].answer[i]=false;
		} else {
			answers[a_id].answer[i]=true;
		}
		answers[a_id].choice.push(result[i].id);
	}
	ilias.questions.showFeedback(a_id);
};

ilias.questions.toggleArea = function(a_id,order) {
	answers[a_id].areas[order]=!answers[a_id].areas[order];
};

ilias.questions.initAreas = function(a_id) {
	if (!answers[a_id]) {
		ilias.questions.initAnswer(a_id, 0, null);
	}
	if (!answers[a_id].areas) {
		answers[a_id].areas = new Array(questions[a_id].answers.length);
		for (var i=0;i<questions[a_id].answers.length;i++) {
			answers[a_id].areas[i]=false;
		}
	}
};


ilias.questions.assImagemapQuestion = function(a_id) {

	answers[a_id].wrong = 0;
	answers[a_id].passed = true;
	answers[a_id].choice = [];

	for (var i=0;i<questions[a_id].answers.length;i++) {
		if ((answers[a_id].areas[i]==false && questions[a_id].answers[i].points > 0) || (answers[a_id].areas[i]==true && questions[a_id].answers[i].points <= 0))
		{
			answers[a_id].passed = false;
			answers[a_id].wrong++;
			answers[a_id].answer[i]=false;
		} else {
			answers[a_id].answer[i]=true;
		}
		if (answers[a_id].areas[i] == true)
		{
			answers[a_id].choice.push(i);
		}
	}
	ilias.questions.showFeedback(a_id);
};

ilias.questions.assMatchingQuestion = (a_id) => {
  const answerData = answers[a_id];
  answerData.wrong = 0;
  answerData.passed = true;
  answerData.choice = [];

  const questionData = questions[a_id];
  let selected = 0, foundCorrect = 0, foundWrong = 0;

  questionData.definitions.forEach((definition, i) => {
    const selectedTerms = JSON.parse(document.querySelector(`#definition_${definition.id} input[type=hidden]`).value);

    selected += selectedTerms.length;

    selectedTerms.forEach((term) => {
      answerData.choice.push(definition.id + '-' + term);

      let found = false;
      for (let j = 0; j < questionData.matchingPairs.length; j++) {
        var matching = questionData.matchingPairs[j];
        if (definition.id != matching.def_id) {
          continue;
        }

        if (term == matching.term_id) {
          found = true;
          break;
        }
      }

      if (found) {
        foundCorrect++;
      } else {
        foundWrong++;
      }
    });
  });

	if (foundCorrect < questionData.matchingPairs.length || foundWrong ) {
    answerData.passed = false;
    answerData.wrong = questionData.matchingPairs.length - foundCorrect;

    if (questionData.matching_mode.toLowerCase() == 'n:n') {
        answerData.wrong += foundWrong;
    }
	}

  if (answerData.passed || questionData.nr_of_tries && answerData.tries >= questionData.nr_of_tries) {
    questionData.terms.forEach((term_definition) => {
      const term = document.querySelector(`#term_${term_definition.id}`);
      term.draggable = false;
      term.classList.remove('draggable');
    });
  }

	ilias.questions.showFeedback(a_id);
};

ilias.questions.assTextSubset = function(a_id) {

	answers[a_id].wrong = 0;
	answers[a_id].passed = false;
	answers[a_id].choice = [];

	var correct_answer_given = false;
	var wrong_answer_given = false;
	var a_node = jQuery('input[name="answers'+a_id+'[]"]');
	for (var i=0;i<a_node.length;i++) {

		var answer = a_node.get(i).value;
		answers[a_id].choice.push(answer);

		if(questions[a_id].matching_method == "ci")
		{
			answer = answer.toLowerCase();
		}

		var found = false;
		for (var c=0;c<questions[a_id].correct_answers.length;c++)
		{
			var correct_answer = questions[a_id].correct_answers[c]["answertext"];

			// decode the HTML entity encoding of the correct answer
			var parsed = new DOMParser().parseFromString(correct_answer, "text/html");
			correct_answer =  parsed.documentElement.textContent;

			if(questions[a_id].matching_method == "ci")
			{
				correct_answer = correct_answer.toLowerCase();
			}
			if(correct_answer == answer && questions[a_id].correct_answers[c]["points"] > 0)
			{
				found = true;

				// check if answer was given multiple times
				for (var j=0;j<i;j++) {
					var old_answer = a_node.get(j).value;
					if(questions[a_id].matching_method == "ci")
					{
						old_answer = old_answer.toLowerCase();
					}
					if(old_answer == answer)
					{
						found = false;
						j = i;
					}
				}
			}
		}
		if(found === false)
		{
			answers[a_id].wrong++;
			answers[a_id].answer[i] = false;
			wrong_answer_given = true;
		}
		else
		{
			answers[a_id].answer[i] = true;
			correct_answer_given = true;
		}
	}

	if(correct_answer_given && !wrong_answer_given)
	{
		answers[a_id].passed = true;
	}

	ilias.questions.showFeedback(a_id);
};


ilias.questions.assClozeTest = function(a_id) {
    let value_found;
    let a_node;
    answers[a_id].wrong = 0;
    answers[a_id].passed = true;
    answers[a_id].isBestSolution = true;
    answers[a_id].choice = [];

    const gaps = questions[a_id].gaps;
    for (let i = 0; i < gaps.length; i++) {
        const gap = gaps[i];
        const type = gap.type;

        if (type !== 1) {
            a_node = jQuery(`input#${a_id}_${i}`).get(0);
            value_found = false;
        }

        let j;
        const items = gap.item;
        const max_points = Math.max(...items.map(item => item.points));
        let points = 0;
        switch (type) {
            case 0:
                for (j = 0; j < items.length; j++) {
                    if (items[j].value !== a_node.value) {
                        continue;
                    }

                    value_found = true;
                    if (items[j].points <= 0) {
                        answers[a_id].passed = false;
                        answers[a_id].wrong++;
                        answers[a_id].answer[i] = false;
                        continue;
                    }

                    answers[a_id].answer[i] = true;
                    points = items[j].points;
                  }
                  break
            case 1:
                a_node = jQuery(`select#${a_id}_${i}`).get(0);
                const selected = a_node.options[a_node.selectedIndex].id;

                if (parseInt(selected) < 0 || items[selected].points <= 0) {
                    answers[a_id].passed = false;
                    answers[a_id].wrong++;
                    answers[a_id].answer[i] = false;
                } else {
                    answers[a_id].answer[i] = true;
                    points = items[selected].points;
                }

                if (parseInt(selected) >= 0) {
                    answers[a_id].choice.push(items[selected].order);
                }
                break;
            case 2:
                for (let j = 0; j < items.length; j++) {
                    a_node.value = a_node.value.replace(',', '.');
                    const lb = parseFloat(items[j].lowerbound);
                    const ub = parseFloat(items[j].upperbound);
                    const val = parseFloat(a_node.value);

                    if (!isNaN(a_node.value) && lb <= val && ub >= val) {
                        value_found = true;
                        if (items[j].points <= 0) {
                            answers[a_id].passed = false;
                            answers[a_id].wrong++;
                            answers[a_id].answer[i] = false;
                        } else {
                            answers[a_id].answer[i] = true;
                            points = items[j].points;
                        }
                    }
                }
                break;
        }

        if (type !== 1) {
            answers[a_id].choice.push(a_node.value);
            if (value_found === false) {
                answers[a_id].passed = false;
                answers[a_id].wrong++;
                answers[a_id].answer[i] = false;
            }
        }

        if (points !== max_points) {
            answers[a_id].isBestSolution = false;
        }
	  }
	  ilias.questions.showFeedback(a_id);
};

ilias.questions.initClozeTest = function(a_id) {
	var closecounter = 0;

    let shuffleItems = (items) => {
        let j, x, i;
        for (i=items.length-1;i>0;i--) {
            j = Math.floor(Math.random() * (i + 1));
            k = items[i];
            items[i] = items[j];
            items[j] = k;
        }
        return items;
    };

	_initClozeTestCallBack = function (found) {
		var type = questions[a_id].gaps[closecounter].type;
		var input;
		if (type == 0 || type == 2) {
			var size = questions[a_id].gaps[closecounter].size;
			if (typeof size == "undefined") {
				size = (type == 0) ? 20 : 4;
			}

			input = jQuery.create('input', {
				'id': a_id + "_" + closecounter,
				'type':      'text',
				'size':      size,
				'maxlength': questions[a_id].gaps[closecounter].size,
				'class':     'ilc_qinput_TextInput'
			});
		}
		if (type==1) {
			input = jQuery.create('select', {'id': a_id+"_"+closecounter, 'class': 'ilc_qinput_ClozeGapSelect'});

            let items = questions[a_id].gaps[closecounter].item;
            if (questions[a_id].gaps[closecounter].shuffle === true) {
                items = shuffleItems(items);
            }
			for (var i=0;i<items.length;i++) {
				var option = jQuery.create('option', {'id': i, 'value':i},items[i].value);
				input.append(option);
			}
		}
		closecounter++;
		return input.outerHTML();
	 };
	var parsed=jQuery("div#"+a_id).get(0).innerHTML.replace(/\[gap[\s\S\d]*?\](.*?)\[\/gap\]/g,
        () => {return _initClozeTestCallBack();});
	jQuery("div#"+a_id).html(parsed);

	const el = document.getElementById("div#"+a_id);
	il.Util.renderMathJax([el]);
};

ilias.questions.initLongMenu = function(a_id) {

	var text = $('#' + a_id).html().split(/\[Longmenu \d+\]/);
	var replaced_text = '';
	for(var key in text){
		replaced_text += text[key];
		if(key < text.length - 1 )
		{
			if(questions[a_id].correct_answers[key][2] == 1)
			{
				replaced_text += '<input class="ilc_qinput_TextInput long_menu_input" name="answer[' + key + ']" value=""/>';
			}
			else
			{
				replaced_text += '<select class="long_menu_input_js_ignore" name="answer[' + key + ']">';
				replaced_text += '<option value=""></option>';
				for(var answer_id in questions[a_id].answers[key])
				{
					replaced_text += '<option value="' + questions[a_id].answers[key][answer_id] + '">'
										+ questions[a_id].answers[key][answer_id] + '</option>';
				}
				replaced_text += '</select><input disabled class="hidden" id="solution_' + key + '"/>';
			}
		}
	};
	$('#' + a_id).html(replaced_text);

	$($('.long_menu_input'), $('#' + a_id)).each(function ( index) {
			var longest = questions[a_id].answers[index].reduce(function (a, b) { return a.length > b.length ? a : b; });
			$( this).attr('size', longest.length);
			$( this ).autocomplete({
				source: questions[a_id].answers[index],
				minLength: 0
			});

		});
};
ilias.questions.assLongMenu = function(a_id) {
	var a_node = $('#' + a_id);
	var value = '';
	answers[a_id].wrong = 0;
	answers[a_id].passed = true;

	for (var i=0;i<questions[a_id].correct_answers.length;i++)
	{
		value = a_node.find("[name='answer[" + i + "]']").val();
		if($.inArray(value , questions[a_id].correct_answers[i][0]) === -1 )
		{
			answers[a_id].wrong++;
		}
	}
	if(answers[a_id].wrong === 0)
	{
		answers[a_id].passed = true;
	}
	else
	{
		answers[a_id].passed = false;
	}

	ilias.questions.showFeedback(a_id);
};

ilias.questions.selectErrorText = function(a_id, node) {

	if(questions[a_id].selected === undefined)
	{
		questions[a_id].selected = [];
	}

	var id = jQuery(node).parent().attr("id");
	var id_index = jQuery.inArray(id, questions[a_id].selected);

	if(id_index > -1)
	{
		jQuery(node).removeClass("ilc_qetitem_ErrorTextSelected");
		questions[a_id].selected.splice(id_index, 1);
	}
	else
	{
		jQuery(node).addClass("ilc_qetitem_ErrorTextSelected");
		questions[a_id].selected.push(id);
	}

	jQuery(node).blur();
};

ilias.questions.assErrorText = function(a_id) {
  answers[a_id].wrong = 0;
	answers[a_id].passed = true;

	if (questions[a_id].selected === undefined) {
		answers[a_id].passed = false;
        ilias.questions.showFeedback(a_id);
        return;
	}

    let found = 0;

    let selected_words = questions[a_id].selected.sort();
    let correct_answers = [];
    questions[a_id].correct_answers.forEach(
        (v) => {
            correct_answers[v.pos] = v;
        }
    );

    let l = 0;
    let i = void 0;
    selected_words.forEach(
        (v) => {
            if (l === 0 && typeof correct_answers[v] === undefined) {
               answers[a_id].wrong++;
               return;
            }
            if (typeof correct_answers[v] !== 'undefined' && correct_answers[v].length === 1) {
                found++;
                l = 0;
                return;
            }
            if (typeof correct_answers[v] !== 'undefined') {
                l++;
                i = v;
                return;
            }
            if (typeof i === 'undefined') {
                answers[a_id].wrong++;
                l = 0;
                return;
            }
            if (typeof correct_answers[i] === 'undefined') {
                i = void 0;
                answers[a_id].wrong++;
                l = 0;
                return;
            }
            if (correct_answers[i].length === l+1) {
                found++;
                l = 0;
                i = void 0;
                return;
            }
            if (correct_answers[i].length > ++l) {
                return;
            }

            answers[a_id].wrong++;
            i = void 0;
            l = 0;
        }
    );

    if (found < questions[a_id].correct_answers.length ||
        answers[a_id].wrong > 0) {
        answers[a_id].passed = false;
    }
    ilias.questions.showFeedback(a_id);
};

ilias.questions.showFeedback = function(a_id) {
	jQuery('#feedback'+a_id).hide();

	// "image map as single choice" not supported yet
	if(questions[a_id].type == "assSingleChoice")
	{
		var txt_wrong_answers = ilias.questions.txt.wrong_answers_single;
	}
	else
	{
		var txt_wrong_answers = ilias.questions.txt.wrong_answers + ': ' +
				answers[a_id].wrong ;
	}

	if (jQuery.inArray(questions[a_id].type, ilias.questions.questionTypesSupportingPartialScoring) === -1) {
		answers[a_id].isBestSolution = answers[a_id].passed;
	}

    if (questions[a_id].type === "assClozeTest" && answers[a_id].isBestSolution === undefined) {
        let total_max_points = 0;
        const gaps = questions[a_id].gaps;
        for (let i = 0; i < gaps.length; i++) {
            total_max_points += Math.max(...gaps[i].item.map(item => item.points));
        }

         answers[a_id].isBestSolution = total_max_points === answers[a_id].scored_points;
    }

	jQuery('#feedback'+a_id).removeClass("ilc_qfeedw_FeedbackWrong");
	jQuery('#feedback'+a_id).removeClass("ilc_qfeedr_FeedbackRight");

	var fbtext = "";

	if (answers[a_id].passed===true || (answers[a_id].tries >=questions[a_id].nr_of_tries && questions[a_id].nr_of_tries!=0)) {
		jQuery('#button'+a_id).prop("disabled",true);

		if (answers[a_id].passed===true) {
			jQuery('#feedback'+a_id).addClass("ilc_qfeedr_FeedbackRight");

			if (answers[a_id].isBestSolution) {
				if (ilias.questions.default_feedback) {
					fbtext = '<b>' + ilias.questions.txt.all_answers_correct + '</b><br />';
				}

				if (questions[a_id].feedback['allcorrect']) {
					fbtext += questions[a_id].feedback['allcorrect'];
				}

				if (jQuery.inArray(questions[a_id].type, ilias.questions.enhancedQuestionTypes) === -1) {
					ilias.questions.showCorrectAnswers(a_id);
				}
			} else {
				if (ilias.questions.default_feedback) {
					fbtext = '<b>' + ilias.questions.txt.enough_answers_correct + '</b><br />'
						+ txt_wrong_answers + '<br />' + ilias.questions.txt.correct_answers_shown;
				} else if (questions[a_id].feedback['onenotcorrect']) {
					fbtext += questions[a_id].feedback['onenotcorrect'];
				}

				ilias.questions.showCorrectAnswers(a_id);
			}

			ilias.questions.scormHandler(a_id,"correct",ilias.questions.toJSONString(answers[a_id]));
		} else {
			jQuery('#feedback'+a_id).addClass("ilc_qfeedw_FeedbackWrong");

			if (ilias.questions.default_feedback) {
				fbtext = '<b>' + ilias.questions.txt.nr_of_tries_exceeded + '</b><br />'
							+ ilias.questions.txt.correct_answers_shown + '<br />';
			}

			if (questions[a_id].feedback['onenotcorrect']) {
				fbtext += questions[a_id].feedback['onenotcorrect'];
			}

			ilias.questions.showCorrectAnswers(a_id);

			ilias.questions.scormHandler(a_id,"incorrect",ilias.questions.toJSONString(answers[a_id]));
		}
	} else {
		if (questions[a_id].nr_of_tries!=0) {
			jQuery('#feedback'+a_id).addClass("ilc_qfeedw_FeedbackWrong");

			var rem = questions[a_id].nr_of_tries - answers[a_id].tries;

			if (ilias.questions.default_feedback)
			{
				fbtext = txt_wrong_answers + '<br />' + ilias.questions.txt.tries_remaining + ': '+ rem + "<br />";
			}

			if (questions[a_id].feedback['onenotcorrect'])
			{
				fbtext += questions[a_id].feedback['onenotcorrect'];
			}

			ilias.questions.scormHandler(a_id,"incorrect",ilias.questions.toJSONString(answers[a_id]));
		} else {
			jQuery('#feedback'+a_id).addClass("ilc_qfeedw_FeedbackWrong");

			if (ilias.questions.default_feedback) {
				fbtext = txt_wrong_answers + '<br /> ' + ilias.questions.txt.please_try_again + '<br />';
			}

			if (questions[a_id].feedback['onenotcorrect']) {
				fbtext += questions[a_id].feedback['onenotcorrect'];
			}

			ilias.questions.scormHandler(a_id,"incorrect",ilias.questions.toJSONString(answers[a_id]));
		}
	}

    fb = fbtext.replace(/&#123;/g, '{').replace(/&#125;/g, '}');
    jQuery('#feedback'+a_id).html(fb);

	const el = document.getElementById('feedback' + a_id);
	if (el) {
		el.style.display = '';
		il.Util.renderMathJax([el]);
	}

	// update question overviews
	if (typeof il.COPagePres != "undefined") {
		il.COPagePres.updateQuestionOverviews();
	}

};


ilias.questions.scormHandler = function(a_id,a_state,a_response) {
	var version;

	if (ScormApi==null) {return;}
	var tries = answers[a_id].tries;
	var i_key;
	var s_key;
	switch (ScormApi.version) {
		case '1.2':
			i_key = "cmi.interactions.";
			s_key = "cmi.core.lesson_status";
			break;
		case '1.3':
			i_key = "cmi.interactions.";
			s_key = "cmi.success_status";
			break;
	}
	if (tries==1) {
		//define interaction
		answers[a_id].interactionId=icount;
		setValue(i_key + answers[a_id].interactionId+".id","interaction_"+a_id);
		setValue(i_key + answers[a_id].interactionId+".type","other");
		setValue(i_key + answers[a_id].interactionId+".result",a_state);
		setValue(i_key + answers[a_id].interactionId+".learner_response",a_response);
		setValue(i_key + answers[a_id].interactionId+".description",questions[a_id].question);
		icount++;
	} else {
		setValue(i_key + answers[a_id].interactionId+".learner_response",a_response);
		setValue(i_key + answers[a_id].interactionId+".result",a_state);
	}

	ilias.questions.updateSuccessStatus();
	if (pager != null)
	{
		pager.updateNextLink();
	}
};

ilias.questions.updateSuccessStatus = function()
{
	var s_key;
	var status = ilias.questions.determineSuccessStatus();


	if (ScormApi==null) {return;}

	if (status=="passed" || ScormApi.version=="1.3" ) {

		switch (ScormApi.version) {
			case '1.2':
				s_key = "cmi.core.lesson_status";
				break;
			case '1.3':
				// bug #9413
				if (status == "") {
					status = "unknown";
				}
				s_key = "cmi.success_status";
				break;
		}

		setValue(s_key,status);
	}
}

ilias.questions.determineSuccessStatus = function()
{
	var status = "";
	var at_least_one = false;
	for (var k in questions) {
		var index=parseInt(k,10);
		if (!isNaN(index)) {
			if (status != "failed")
			{
				status = "passed";
			}
			if (!answers[index]) {
				status = "failed";
			} else {
				if (answers[index].passed!=true) {status="failed";}
			}
		}
	}
	return status;
}

ilias.questions.showCorrectAnswers =function(a_id) {

	switch (questions[a_id].type) {
		case 'assSingleChoice':
			var max = 0; // #10772
			for (var i=0;i<questions[a_id].answers.length;i++) {
				if (questions[a_id].answers[i].points > max)
				{
					max = questions[a_id].answers[i].points;
				}
				jQuery('input[name="answers'+a_id+'"]').eq(i).prop("disabled",true);
				jQuery('input[name="answers'+a_id+'"]').eq(i).prop("checked",false);
			}
			for (var i=0;i<questions[a_id].answers.length;i++) {
				if (questions[a_id].answers[i].points == max) {
					jQuery('input[name="answers'+a_id+'"]').eq(i).prop("checked",true);
				}
			}
			break;
		   //end assSingleChoice

		case 'assMultipleChoice':
			for (var i=0;i<questions[a_id].answers.length;i++) {
				if (questions[a_id].answers[i].points_checked > 0) {
					jQuery('input[name="answers'+a_id+'"]').eq(i).prop("checked",true);
				} else {
					jQuery('input[name="answers'+a_id+'"]').eq(i).prop("checked",false);
				}
				jQuery('input[name="answers'+a_id+'"]').eq(i).prop("disabled",true);

			}
			break;
			//end assMultipleChoice

		case 'assKprimChoice':
			for( var i = 0; i < questions[a_id].answers.length; i++ )
			{
				var correctness = questions[a_id].answers[i].correctness ? 1 : 0;

				var inputs = jQuery('input[name="kprim_choice_'+a_id+'_result_'+questions[a_id].answers[i].order+'"]');

				inputs.each(
					function(pos, input)
					{
						if( jQuery(input).val() == questions[a_id].answers[i].correctness )
						{
							jQuery(input).prop('checked', true);
						}
						else
						{
							jQuery(input).prop('checked', false);
						}

						jQuery(input).prop('disabled', true);
					}
				);
			}
			break;
		//end assKprimChoice

		case 'assImagemapQuestion':
			for (var i=0;i<questions[a_id].answers.length;i++) {
				// display correct
				if (questions[a_id].answers[i].points > 0) {
					// is already selected?
					if(!jQuery('#canvas_' + a_id + '_' + i).attr('id')) {
						mouseclick(null,document.getElementById(a_id+"_"+questions[a_id].answers[i].order));
					}
					// disbale answer options
					document.querySelectorAll(`map[name="map${a_id}"] area`).forEach(function(area) {
						area.addEventListener('mouseover', function(event) {
							event.stopImmediatePropagation();
						}, true);
						area.addEventListener('mouseout', function(event) {
							event.stopImmediatePropagation();
						}, true);
						area.addEventListener('click', function(event) {
							event.stopImmediatePropagation();
						}, true);
					});
				}
				// remove incorrect
				else {
					jQuery('#canvas_' + a_id + '_' + i).remove();
				}
			}
			break;
		   	//end assImagemapQuestion

		case 'assOrderingQuestion':
		case 'assOrderingHorizontal':
			const answers = questions[a_id].answers;
			const answers_sorted = answers.sort(sortBySolutionorder);
			const items=document.querySelectorAll(`#order${a_id} > .answers`);
      items.forEach(
        (item, i) => {
          item.draggable = false;
          item.id = i + 1;
          let content_item = item.firstElementChild
          if (content_item.firstElementChild !== null) {
            content_item = content_item.firstElementChild;
          }
          content_item.innerHtml = answers_sorted[i].answertext;
        }
      );
			ilias.questions.handleOrderingImages(a_id);
		break;
		//end assOrderingQuestion

		case 'assMatchingQuestion':
            (function($){

                // have a look to #10353 anytime (fixen halt auch ohne netz am start)

                var matchings = questions[a_id].matchingPairs;
                var engineInstance = questions[a_id].engineInstance

                engineInstance.reset();

                $(matchings).each(function(pos, matching){
                    engineInstance.addMatching(matching.def_id, matching.term_id);
                });

                engineInstance.reinit();

            })(jQuery);
		break;
		//end assMatchingQuestion

        case 'assClozeTest':
            for (let i = 0; i < questions[a_id].gaps.length; i++) {
                const gap = questions[a_id].gaps[i];
                const type = gap.type;
                const items = gap.item;
                const maxPoints = Math.max(...items.map(item => item.points));
                const input = jQuery(`input#${a_id}_${i}`);
                const select = jQuery(`select#${a_id}_${i}`);
                let best_values;

                switch (type) {
                    case 0:
                        best_values = items.filter(item => item.points === maxPoints).map(item => item.value);
                        input.val(best_values.join(' / '));
                        input.prop('disabled', true);
                        break;
                    case 1:
                        best_values = items.filter(item => item.points === maxPoints).map(item => item.value);
                        const option = jQuery(`select#${a_id}_${i} option[id="1"]`);
                        option.prop('selected', true);
                        option.text(best_values.join(' / '));
                        select.prop('disabled', true);
                        break;
                    case 2:
                        const best_value = items.find(item => item.points === maxPoints).value;
                        input.val(best_value);
                        input.prop('disabled', true);
                }
			}
		break;
		//end assClozeTest

		case 'assLongMenu':
			var a_node = $('#' + a_id);
			var correct_solution = '';
				for (var i=0;i<questions[a_id].correct_answers.length;i++)
				{
					a_node.find("[name='answer[" + i + "]']").prop("disabled",true);
					correct_solution = '';
					for (var j=0;j<questions[a_id].correct_answers[i][0].length;j++)
					{
						if (correct_solution.length > 0) {
							correct_solution += ' ' + ilias.questions.txt.correct_answers_separator + ' ';
						}
						correct_solution += questions[a_id].correct_answers[i][0][j];
					}
					if(questions[a_id].correct_answers[i][2] == 1)
					{
						a_node.find("[name='answer[" + i + "]']").val(correct_solution);
						a_node.find("[name='answer[" + i + "]']").attr('size', correct_solution.length);
					}
					else
					{
						a_node.find("[name='answer[" + i + "]']").hide();
						a_node.find("[id=solution_" + i + "]").removeClass('hidden');
						a_node.find("[id=solution_" + i + "]").val(correct_solution).attr('size', correct_solution.length);
					}
				}
			break;
		//end assLongMenu

		case 'assTextSubset':
			var a_node = jQuery('input[name="answers'+a_id+'[]"]');
			var choice = [];
			for (var i=0;i<a_node.length;i++) {

				var answer = a_node.get(i).value;
				jQuery(a_node[i]).prop("disabled",true);

				if(questions[a_id].matching_method == "ci")
				{
					answer = answer.toLowerCase();
				}

				var found = false;
				for (var c=0;c<questions[a_id].correct_answers.length;c++)
				{
					var correct_answer = questions[a_id].correct_answers[c]["answertext"];
					// decode the HTML entity encoding of the correct answer
					var parsed = new DOMParser().parseFromString(correct_answer, "text/html");
					correct_answer =  parsed.documentElement.textContent;

					if(questions[a_id].matching_method == "ci")
					{
						correct_answer = correct_answer.toLowerCase();
					}

					if(correct_answer == answer)
					{
						found = true;
						choice.push(c);
					}
				}
				if(found === false)
				{
					jQuery(a_node[i]).val("");
				}
			}
			var correct_info = "";
			var correct_count = 0;
			for (var c=0;c<questions[a_id].correct_answers.length;c++)
			{
				if($.inArray(c, choice) == -1)
				{
					if (questions[a_id].correct_answers[c]["points"] > 0) {
						correct_info = correct_info + "<li>" + questions[a_id].correct_answers[c]["answertext"] + "</li>";
						correct_count++;
					}
				}
			}
			if(correct_info.length)
			{
				var elements = jQuery("#container"+a_id+" > .ilc_answers");
				if(correct_count > 1)
				{
					var correct_header = ilias.questions.txt.correct_answers_also;
				}
				else
				{
					var correct_header = ilias.questions.txt.correct_answer_also;
				}
				elements.eq(elements.length -1).after("<br/>" +  correct_header +
					"<ul>" + correct_info + "</ul>");
			}
			break;
			//end assTextSubset

		case 'assErrorText':
            correct_answers = questions[a_id].correct_answers;
            for (let i=0;i<correct_answers.length;i++) {
                let node = document.getElementById(correct_answers[i]['pos']);
                if (node.length === 0) {
                    continue;
                }
                for (let j=1;j<correct_answers[i].length;j++) {
                    node.parentNode.nextElementSibling.remove();
                }

                node.outerHTML = '<span class="ilc_qetcorr_ErrorTextCorrected">' +
					correct_answers[i]["answertext_wrong"] + '</span>' + correct_answers[i]["answertext_correct"];

			}
			break;
			//end assErrorText
	}
};

function sortBySolutionorder(thisObject,thatObject) {
	if (thisObject.order > thatObject.order) {
		return 1;
	}
	else if (thisObject.order < thatObject.order) {
		return -1;
	}
	return 0;
}

ilias.questions.fix_imageurls = function(node)
{
	var container =jQuery(node).find('img');
	for (var i=0;i<container.length;i++) {
		container[i].src = "objects/" +  getFname(container[i].src);
	}
};

ilias.questions.toJSONString =function(v, tab)
{
	tab = tab ? tab : "";
	var nl = tab ? "\n" : "";
	function fmt(n) {
		return (n < 10 ? '0' : '') + n;
	}
	function esc(s) {
		var c = {'\b': '\\b', '\t': '\\t', '\n': '\\n', '\f': '\\f', '\r': '\\r', '"' : '\\"', '\\': '\\\\'};
		return '"' + s.replace(/[\x00-\x1f\\"]/g, function (m) {
			var r = c[m];
			if (r) {
				return r;
			} else {
				r = m.charAt(0);
				return "\\u00" + (r < 16 ? '0' : '') + r.toString(16);
			}
		}) + '"';
	}
	switch (typeof v) {
	case 'string':
		return esc(v);
	case 'number':
		return isFinite(v) ? String(v) : 'null';
	case 'boolean':
		return String(v);
	case 'object':
		if (v===null) {
			return 'null';
		} else if (v instanceof Date) {
			return '"' + v.getValue(v) + '"'; // msec not ISO
		} else if (v instanceof Array) {
			var ra = new Array();
			for (var i=0, ni=v.length; i<ni; i+=1) {
				ra.push(v[i]===undefined ? 'null' : ilias.questions.toJSONString(v[i], tab.charAt(0) + tab));
			}
			return '[' + nl + tab + ra.join(',' + nl + tab) + nl + tab + ']';
		} else {
			var ro = new Array();
			for (var k in v) {
				if (v.hasOwnProperty && v.hasOwnProperty(k)) {
					ro.push(esc(String(k)) + ':' + ilias.questions.toJSONString(v[k], tab.charAt(0) + tab));
				}
			}
			return '{' + nl + tab + ro.join(',' + nl + tab) + nl + tab + '}';
		}
	}
};


//jquery extensions

jQuery.fn.outerHTML = function() {
    return jQuery('<div>').append( this.eq(0).clone() ).html();
};

jQuery.fn.textLimiter = function(){
	return this.each(function(){
			if(typeof(nr) == "undefined") { nr = 0; }
			var counter_id	 = 'counter' +nr;
			var max			 = this.getAttribute('maxlength');
			var html_counter = '<br>Remaining characters: <span id="' +counter_id + '" class="counter"><span>' +max+ '</span></div>';
			jQuery(this).after(html_counter);
			var jquery_pattern = '#' +counter_id +' > span';
			this.relatedElement = jQuery(jquery_pattern)[0];
			nr++;
			jQuery(this).bind("keyup", function(){
				var maxLength	  = this.getAttribute('maxlength');
				var currentLength = this.value.length;
				if(currentLength >= maxLength) {
					this.relatedElement.className = 'toomuch';
					this.value = this.value.substring(0, maxLength);
				} else {
					this.relatedElement.className = '';
				}
				var left_over = maxLength - currentLength;
				this.relatedElement.firstChild.nodeValue = left_over;
			});
	});
};

(function(jQuery) {

 	// register jQuery extension
	jQuery.extend({
		create: function(element, attributes, children) {

			// create new element
			var elem = jQuery(document.createElement(element));

			// add passed attributes
			if (typeof(attributes) == 'object') {
				for (key in attributes) {
					elem.attr(key, attributes[key]);
				}
			}

			// add passed child elements
			if (typeof(children) == 'object') {
				for (i = 0; i < children.length; i++) {
					elem.append(children[i]);
				}
			} else if (typeof(children) != 'undefined' && children != null) {
				elem.text(children.toString());
			}

			return elem;
		}
	});

})(jQuery);


//add question specific css class
jQuery(document).ready(function() {
	/*
	for (var q in questions) {
		var qType = questions[q].type;
		var cssClass =  qType.substring(3,qType.length);
		jQuery('#container'+questions[q].id).parents('.ilc_question_Standard').addClass("ilc_question_"+cssClass);
	}
	*/
});


(function(jQuery) {
	var has_VML, create_canvas_for, add_shape_to, clear_canvas, shape_from_area,
		canvas_style, fader, hex_to_decimal, css3color, is_image_loaded;

	var counter = 0;

	has_canvas = document.createElement('canvas');
	has_canvas = has_canvas && has_canvas.getContext;

	// IE9 supports canvas, so no need to support anything else
	if(!has_canvas) {
		jQuery.fn.maphilight_mod = function() { return this; };
		return;
	}

	fader = function(element, opacity, interval) {
		if(opacity <= 1) {
			element.style.opacity = opacity;
			window.setTimeout(fader, 10, element, opacity + 0.1, 10);
		}
	};

	hex_to_decimal = function(hex) {
		return Math.max(0, Math.min(parseInt(hex, 16), 255));
	};
	css3color = function(color, opacity) {
		return 'rgba('+hex_to_decimal(color.substr(0,2))+','+hex_to_decimal(color.substr(2,2))+','+hex_to_decimal(color.substr(4,2))+','+opacity+')';
	};
	create_canvas_for = function(img, id) {
		var width = jQuery(img).prop("width");
		var height = jQuery(img).prop("height");
		if(typeof(img.width) == "number")
		{
			width = img.width;
			height = img.height;
		}
		var c = jQuery('<canvas id="canvas_' + id + '" style="width:'+width+'px;height:'+height+'px;"></canvas>').get(0);
		c.width = width;
		c.height = height;
		c.getContext("2d").clearRect(0, 0, c.width, c.height);
		return c;
	};

	add_shape_to = function(canvas, shape, coords, options, name)
	{
		var i, context = canvas.getContext('2d');
		context.beginPath();

		if(shape == 'rect')
		{
			context.rect(coords[0], coords[1], coords[2] - coords[0], coords[3] - coords[1]);
		}
		else if(shape == 'poly')
		{
			context.moveTo(coords[0], coords[1]);

			for(i=2; i < coords.length; i+=2)
			{
				context.lineTo(coords[i], coords[i+1]);
			}

		}
		else if(shape == 'circ')
		{
			context.arc(coords[0], coords[1], coords[2], 0, Math.PI * 2, false);
		}

		context.closePath();

		if(options.fill)
		{
			context.fillStyle = css3color(options.fillColor, options.fillOpacity);
			context.fill();
		}
		if(options.stroke)
		{
			context.strokeStyle = css3color(options.strokeColor, options.strokeOpacity);
			context.lineWidth = options.strokeWidth;
			context.stroke();
		}
		if(options.fade)
		{
			fader(canvas, 0);
		}
	};

	clear_canvas = function(canvas, area) {
		canvas.getContext('2d').clearRect(0, 0, canvas.width,canvas.height);
	};

	shape_from_area = function(area)
	{
		var i, coords = area.getAttribute('coords').split(',');

		for (i=0; i < coords.length; i++) { coords[i] = parseFloat(coords[i]); }

		return [area.getAttribute('shape').toLowerCase().substr(0,4), coords];

	};

	is_image_loaded = function(img) {
		if(!img.complete) { return false; } // IE (probably buggy in IE9+)
		if(typeof img.naturalWidth != "undefined" && img.naturalWidth == 0) { return false; } // Others
		return true;
	};

	canvas_style = {
		position: 'absolute',
		left: 0,
		top: 0,
		padding: 0,
		border: 0
	};

	jQuery.fn.maphilight_mod = function(opts) {
		opts = jQuery.extend({}, jQuery.fn.maphilight_mod.defaults, opts);

		return this.each(function() {

			var img, wrap, options, map, canvas, canvas_always, mouseover, highlighted_shape, question_id;
			img = jQuery(this);

			if(!is_image_loaded(this)) {
				// If the image isn't fully loaded, this won't work right.  Try again later.
				return window.setTimeout(function() {
					img.maphilight_mod(opts);
				}, 200);
			}

			options = jQuery.metadata ? jQuery.extend({}, opts, img.metadata()) : opts;

			map = jQuery('map[name="'+img.attr('usemap').substr(1)+'"]');

			if(!(img.is('img') && img.attr('usemap') && map.length > 0)) { return; }

			if(img.hasClass('maphilighted_mod')) {
				// We're redrawing an old map, probably to pick up changes to the options.
				// Just clear out all the old stuff.
				var wrapper = img.parent();
				img.insertBefore(wrapper);
				wrapper.remove();
				// alert('yes');
			}

			wrap = jQuery('<div>').css({display:'block',background:'url("'+this.src+'")',position:'relative',padding:0,width:this.width,height:this.height});
			img.before(wrap).css('opacity', 0).css(canvas_style).remove();

			wrap.append(img);

			question_id = img.attr('usemap');
		    question_id = question_id.substr(4);

			canvas = create_canvas_for(this, question_id);
			jQuery(canvas).css(canvas_style);

			mouseover = function(e)
			{
				var shape, area_options;
				area_options = jQuery.metadata ? jQuery.extend({}, options, jQuery(this).metadata()) : options;

				if (area_options.linked)
				{
					var thislinked = area_options.linked;

					jQuery(map).find('area[coords]').each(function()
					{
						var shape, area_options, object;
						area_options = jQuery.metadata ? jQuery.extend({}, options, jQuery(this).metadata()) : options;

						if (thislinked == area_options.linked) {
							shape = shape_from_area(this);
							add_shape_to(canvas, shape[0], shape[1], area_options, "highlighted", null);
						}

					});
				}
				else
				{
					shape = shape_from_area(this);
					add_shape_to(canvas, shape[0], shape[1], area_options, "highlighted", null);
				}


				//if(!area_options.alwaysOn)
				//{
				// 	shape = shape_from_area(this);
				// 	add_shape_to(canvas, shape[0], shape[1], area_options, "highlighted", null);
				//}

			};


			draw = function(object, target_canvas)
			{
				var shape, area_options, object;
				area_options = jQuery.metadata ? jQuery.extend({}, options, jQuery(this).metadata()) : options;

				var arr_map = jQuery(object).attr("id").split("_");
				var str_cmap = '.cmap' + arr_map[0];
				canvas_always = create_canvas_for($(str_cmap).get(), jQuery(object).attr("id"));
				jQuery(canvas_always).css(canvas_style);

				$(str_cmap).before(canvas_always);

				shape = shape_from_area(object);

				add_shape_to(canvas_always, shape[0], shape[1], area_options, "");
			};

			mouseclick = function(e,id)
			{
				var shape, area_options, object;
				area_options = jQuery.metadata ? jQuery.extend({}, options, jQuery(this).metadata()) : options;

				if (id) {
					object = id;
				}
				else {
					object = this;
				}
				if (!jQuery('#canvas_' + jQuery(object).attr('id')).attr('id'))
				{
					if (area_options.linked)
					{
						var thislinked = area_options.linked;

						jQuery(map).find('area[coords]').each(function()
						{
							var shape, area_options, object;
							area_options = jQuery.metadata ? jQuery.extend({}, options, jQuery(this).metadata()) : options;

							if (thislinked == area_options.linked) {
								// alert(jQuery(this).attr('id') + ' ' + area_options.linked);
								draw(this, canvas);
							}

						});
					}
					else
					{
						if (!questions[question_id].is_multiple) {
							// remove all areas
							for (var i=0;i<questions[question_id].answers.length;i++) {
								jQuery('#canvas_' + question_id + '_' + i).remove();
								if (jQuery(object).attr('id') != question_id + '_' + i) {
									answers[question_id].areas[i] = false;
								}
							}
							//clear_canvas(canvas);
						}

						draw(object, canvas);
					}
				}
				else
				{
					if (area_options.linked)
					{
						var thislinked = area_options.linked;

						jQuery(map).find('area[coords]').each(function()
						{
							var shape, area_options, object;
							area_options = jQuery.metadata ? jQuery.extend({}, options, jQuery(this).metadata()) : options;

							if (thislinked == area_options.linked) {
								jQuery('#canvas_' + jQuery(this).attr('id')).remove();
							}
						});
						clear_canvas(canvas);
					}
					else
					{
						jQuery('#canvas_' + jQuery(object).attr('id')).remove();
						clear_canvas(canvas);
					}
				}
			};

			if(options.alwaysOn) {
				jQuery(map).find('area[coords]').each(mouseover);
			} else {
				if(jQuery.metadata) {
					// If the metadata plugin is present, there may be areas with alwaysOn set.
					// We'll add these to a *second* canvas, which will get around flickering during fading.
					jQuery(map).find('area[coords]').each(function() {

						var shape, area_options;
						area_options = jQuery.metadata ? jQuery.extend({}, options, jQuery(this).metadata()) : options;

						if(area_options.alwaysOn)
						{
							draw(this, canvas);
						}
					});
				}
				jQuery(map).find('area[coords]').unbind();
				jQuery(map).find('area[coords]').mouseover(mouseover).mouseout(function(e) { clear_canvas(canvas); });
				jQuery(map).find('area[coords]').click(mouseclick);
			}

			img.before(canvas); // if we put this after, the mouseover events wouldn't fire.
			img.addClass('maphilighted_mod');

			// if question was not answered correctly yet, "reload" active areas
			if(ilias.questions.answers[question_id] && ilias.questions.answers[question_id].passed != true)
			{
				for (i=0; i < ilias.questions.answers[question_id].areas.length; i++){
					if(ilias.questions.answers[question_id].areas[i] == true)
					{
						var canvas_id = question_id + '_' + i;
						if (!jQuery('#canvas_' + canvas_id).attr('id'))
						{
							var selected_area = jQuery(map).find('area[id="'+ canvas_id + '"]');
							draw(jQuery(selected_area).get(0), canvas);
						}
					}
				};
			}

		});
	};

	jQuery.fn.maphilight_mod.defaults = {
		fill: true,
		fillColor: 'ff6633',
		fillOpacity: 0.4,
		stroke: true,
		strokeColor: 'ff6633',
		strokeOpacity: 1,
		strokeWidth: 2,
		fade: true,
		alwaysOn: false
	};
})(jQuery);


function getFname(yStr){
	var sFileName = "";
	for (nloop=yStr.length-1;nloop>1;nloop--){
		if (yStr.charAt(nloop)=="/"){
			sFileName=yStr.substring(nloop+1,yStr.length);
			break;
		}
		if (yStr.charAt(nloop)=="\\"){  // backslash must be escaped
			sFileName=yStr.substring(nloop+1,yStr.length);
			break;
		}
	}
	return sFileName;
}

answers = ilias.questions.answers;
